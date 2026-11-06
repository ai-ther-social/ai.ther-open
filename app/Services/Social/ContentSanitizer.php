<?php

declare(strict_types=1);

namespace App\Services\Social;

use App\Enums\SocialAccount\Platform;
use App\Models\Post;
use App\Support\LinkTlds;

class ContentSanitizer
{
    /**
     * Splits a candidate URL into the character that precedes it, prefix (scheme,
     * optional userinfo and `www.`), host, the host's last label and the path. The
     * boundary is consumed rather than looked behind so the same expression runs on
     * browsers without lookbehind, and it is put back untouched by the callback. An explicit scheme is proof on its
     * own that the token is a URL; a bare host only counts when its last label is a
     * delegated TLD, the single thing telling `acme.com` apart from `Node.js`.
     *
     * Hosts are matched as Unicode letters and digits so internationalised domains
     * (`café.com`, `пример.рф`) are recognised, and the lookbehind keeps a bare host
     * that follows an `@` out — that is an email address, which X does not link.
     */
    private const LINK_PATTERN = '~(^|[^\p{L}\p{N}\p{M}_@/.])((?:https?://(?:[^\s/@]+@)?)?(?:www\.)?)((?:[\p{L}\p{N}](?:[\p{L}\p{N}\p{M}-]*[\p{L}\p{N}\p{M}])?\.)+([\p{L}\p{N}\p{M}-]{2,63}))(?![\p{L}\p{N}\p{M}-])((?:/\S*)?)~iu';

    /**
     * The element names a post stored by the former rich editor can carry, as a
     * regex alternation. The obsolete ones are listed too: content written years
     * ago still has to lose its markup, and one name left out would publish a
     * tag as literal text.
     */
    private const HTML_ELEMENT_NAMES = 'a|abbr|acronym|address|applet|area|article|aside|audio|b|base|basefont|bdi|bdo|big|blockquote|body|br|button|canvas|caption|center|cite|code|col|colgroup|data|datalist|dd|del|details|dfn|dialog|dir|div|dl|dt|em|embed|fieldset|figcaption|figure|font|footer|form|frame|frameset|h[1-6]|head|header|hgroup|hr|html|i|iframe|img|input|ins|kbd|label|legend|li|link|main|map|mark|marquee|menu|meta|meter|nav|noframes|noscript|object|ol|optgroup|option|output|p|param|picture|pre|progress|q|rp|rt|ruby|s|samp|script|section|select|slot|small|source|span|strike|strong|style|sub|summary|sup|table|tbody|td|template|textarea|tfoot|th|thead|time|title|tr|track|tt|u|ul|var|video|wbr|xmp';

    /**
     * A `<` that does not open one of those elements is something the person
     * typed (`I <3`, `price < 10`, `array<int>`, `C:<algo>`), because the
     * composer stores plain text. It is escaped to `&lt;` before any tag
     * handling runs: `strip_tags()` would otherwise drop everything after it.
     * Only a real element name is treated as markup, so a legacy post keeps
     * losing its tags while a typed bracket survives as text.
     */
    private const TYPED_BRACKET_PATTERN = '~<(?!/?(?:'.self::HTML_ELEMENT_NAMES.')\b[^<>]*>)~i';

    /**
     * The post's text as its network receives it, or null when it has none.
     */
    public function forPost(Post $post): ?string
    {
        return filled($post->content) ? $this->sanitize($post->content, $post->platform) : null;
    }

    public function sanitize(string $content, Platform $platform): string
    {
        $content = $this->escapeTypedBrackets($content);

        return match ($platform) {
            Platform::LinkedIn, Platform::LinkedInPage => $this->convertBoldAndStrip($content),
            Platform::Telegram => $this->toTelegramHtml($content),
            Platform::X => $this->defuseLinks($this->stripHtml($content)),
            default => $this->stripHtml($content),
        };
    }

    /**
     * The content as a reader will see it, which is what a character limit applies
     * to. Mirrors {@see self::sanitize()} arm for arm, because only one of them
     * leaves markup behind:
     *
     * - Telegram is handed HTML with entities escaped for `parse_mode=HTML`, so its
     *   tags and entities both resolve away — `&amp;` renders as one character.
     * - Everything else, X and Mastodon included, is already plain text: the
     *   defused form is literally what gets posted, so it counts as-is.
     */
    public function displayText(string $content, Platform $platform): string
    {
        $sanitized = $this->sanitize($content, $platform);

        return match ($platform) {
            Platform::Telegram => html_entity_decode(strip_tags($sanitized), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            default => $sanitized,
        };
    }

    /**
     * Determine whether the reader-visible content contains a URL recognised
     * by the same rules used for X link defusing.
     */
    public function containsLink(string $content): bool
    {
        $content = $this->stripHtml($this->escapeTypedBrackets($content));
        preg_match_all(self::LINK_PATTERN, $content, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $prefix = $match[2] ?? '';
            $tld = $match[4] ?? '';

            if ($prefix !== '' || LinkTlds::has($tld)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Rewrites every URL into a non-clickable form (`example.com` →
     * `example(.)com`), dropping the scheme and any `www.` prefix and breaking
     * every dot of the host — leaving one intact dot would still leave a
     * resolvable domain for X to detect.
     *
     * X bills a post carrying a link at a much higher rate than a plain post, and
     * its algorithm demotes link posts, so neither side of that wants the raw URL.
     * Off by default; opt in with `X_DEFUSE_LINKS`.
     */
    private function defuseLinks(string $content): string
    {
        if (! config('trypost.platforms.x.defuse_links')) {
            return $content;
        }

        $defused = preg_replace_callback(
            self::LINK_PATTERN,
            function (array $matches): string {
                [$whole, $boundary, $prefix, $host, $tld] = $matches;
                $path = $matches[5] ?? '';

                if ($prefix === '' && ! LinkTlds::has($tld)) {
                    return $whole;
                }

                return $boundary.str_replace('.', '(.)', $host).$path;
            },
            $content,
        );

        return $defused ?? $content;
    }

    /**
     * Telegram's `parse_mode=HTML` accepts a small tag allowlist and rejects
     * the rest; bare ampersands must be escaped or the parser errors.
     */
    private function toTelegramHtml(string $content): string
    {
        $content = $this->blocksToLines($content);

        // Normalize to Telegram's tag names, then keep only its allowlist.
        $content = preg_replace(['/<(\/?)strong>/i', '/<(\/?)em>/i'], ['<$1b>', '<$1i>'], $content);
        $content = strip_tags($content, ['b', 'i', 'u', 's', 'a', 'code', 'pre']);

        // Telegram requires every <a> to carry an href; drop bare anchors so the parser doesn't reject the whole message.
        $content = preg_replace('/<a(?![^>]*\shref=)[^>]*>(.*?)<\/a>/is', '$1', $content);

        // Escape bare ampersands while leaving existing entities intact.
        $content = preg_replace('/&(?!(?:amp|lt|gt|quot|#\d+);)/', '&amp;', $content);

        $content = preg_replace("/\n{3,}/", "\n\n", $content);

        return trim($content);
    }

    /**
     * Escapes a `<` that opens no HTML element, so the text the person typed
     * around it reaches the platform instead of being eaten by `strip_tags()`.
     * The escape is an entity, so `stripHtml()` decodes it back to the same
     * character and Telegram sends it as valid `parse_mode=HTML`.
     */
    private function escapeTypedBrackets(string $content): string
    {
        return preg_replace(self::TYPED_BRACKET_PATTERN, '&lt;', $content) ?? $content;
    }

    private function stripHtml(string $content): string
    {
        $content = $this->blocksToLines($content);

        // Strip remaining HTML tags
        $content = strip_tags($content);

        // Decode HTML entities
        $content = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Clean up excessive newlines (max 2 consecutive)
        $content = preg_replace("/\n{3,}/", "\n\n", $content);

        return trim($content);
    }

    /**
     * Block markup of older rich-editor posts as line breaks: a paragraph,
     * heading, quote or line break ends a line and a list item starts with a dash.
     */
    private function blocksToLines(string $content): string
    {
        return (string) preg_replace(
            ['~<p\b[^>]*>~i', '~<li\b[^>]*>~i', '~<br\s*/?>|</(?:p|li|div|h[1-6]|blockquote)>~i'],
            ['', '- ', "\n"],
            $content,
        );
    }

    /**
     * The content as plain text, without touching the per-platform rules.
     * Used by the length rules and the mail excerpt.
     */
    public function plainText(string $content): string
    {
        return $this->stripHtml($this->escapeTypedBrackets($content));
    }

    private function convertBoldAndStrip(string $content): string
    {
        // Convert <strong>/<b> to Unicode bold characters for LinkedIn
        $content = preg_replace_callback(
            '/<(?:strong|b)>(.*?)<\/(?:strong|b)>/si',
            fn ($matches) => $this->toUnicodeBold($matches[1]),
            $content
        );

        // Convert <u> to Unicode underline
        $content = preg_replace_callback(
            '/<u>(.*?)<\/u>/si',
            fn ($matches) => $this->toUnicodeUnderline($matches[1]),
            $content
        );

        return $this->stripHtml($content);
    }

    private function toUnicodeBold(string $text): string
    {
        $map = [
            'a' => '𝗮', 'b' => '𝗯', 'c' => '𝗰', 'd' => '𝗱', 'e' => '𝗲',
            'f' => '𝗳', 'g' => '𝗴', 'h' => '𝗵', 'i' => '𝗶', 'j' => '𝗷',
            'k' => '𝗸', 'l' => '𝗹', 'm' => '𝗺', 'n' => '𝗻', 'o' => '𝗼',
            'p' => '𝗽', 'q' => '𝗾', 'r' => '𝗿', 's' => '𝘀', 't' => '𝘁',
            'u' => '𝘂', 'v' => '𝘃', 'w' => '𝘄', 'x' => '𝘅', 'y' => '𝘆', 'z' => '𝘇',
            'A' => '𝗔', 'B' => '𝗕', 'C' => '𝗖', 'D' => '𝗗', 'E' => '𝗘',
            'F' => '𝗙', 'G' => '𝗚', 'H' => '𝗛', 'I' => '𝗜', 'J' => '𝗝',
            'K' => '𝗞', 'L' => '𝗟', 'M' => '𝗠', 'N' => '𝗡', 'O' => '𝗢',
            'P' => '𝗣', 'Q' => '𝗤', 'R' => '𝗥', 'S' => '𝗦', 'T' => '𝗧',
            'U' => '𝗨', 'V' => '𝗩', 'W' => '𝗪', 'X' => '𝗫', 'Y' => '𝗬', 'Z' => '𝗭',
            '0' => '𝟬', '1' => '𝟭', '2' => '𝟮', '3' => '𝟯', '4' => '𝟰',
            '5' => '𝟱', '6' => '𝟲', '7' => '𝟳', '8' => '𝟴', '9' => '𝟵',
        ];

        return strtr($text, $map);
    }

    private function toUnicodeUnderline(string $text): string
    {
        // Unicode combining underline character
        return implode('', array_map(
            fn ($char) => $char."\u{0332}",
            mb_str_split($text)
        ));
    }
}
