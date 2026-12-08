@php
    $helpdesk = \App\Support\Helpdesk\HelpdeskSettings::current();
    $helpdeskUser = auth()->user();
@endphp

@if ($helpdesk->rendersScript())
    @if ($helpdesk->provider === \App\Support\Helpdesk\HelpdeskSettings::PROVIDER_CRISP)
<script>
    window.$crisp = [];
    window.CRISP_WEBSITE_ID = @js($helpdesk->websiteId);
    @if ($helpdesk->hideDefaultLauncher)
    window.$crisp.push(['do', 'chat:hide']);
    @endif
    @if ($helpdeskUser)
        @if (filled($helpdeskUser->email))
    window.$crisp.push(['set', 'user:email', [@js($helpdeskUser->email)]]);
        @endif
        @if (filled($helpdeskUser->name))
    window.$crisp.push(['set', 'user:nickname', [@js($helpdeskUser->name)]]);
        @endif
    @endif
    (function () {
        var d = document;
        var s = d.createElement('script');
        s.src = 'https://client.crisp.chat/l.js';
        s.async = true;
        d.getElementsByTagName('head')[0].appendChild(s);
    })();
</script>
    @elseif ($helpdesk->provider === \App\Support\Helpdesk\HelpdeskSettings::PROVIDER_CHATWOOT)
<script>
    window.chatwootSettings = {
        hideMessageBubble: @js($helpdesk->hideDefaultLauncher),
    };
    (function (d, t) {
        var BASE_URL = @js($helpdesk->baseUrl);
        var g = d.createElement(t), s = d.getElementsByTagName(t)[0];
        g.src = BASE_URL + '/packs/js/sdk.js';
        g.async = true;
        s.parentNode.insertBefore(g, s);
        g.onload = function () {
            if (window.chatwootSDK) {
                window.chatwootSDK.run({
                    websiteToken: @js($helpdesk->websiteId),
                    baseUrl: BASE_URL,
                });
            }
        };
    })(document, 'script');
    @if ($helpdeskUser)
    window.addEventListener('chatwoot:ready', function () {
        if (window.$chatwoot) {
            window.$chatwoot.setUser(@js((string) $helpdeskUser->id), {
                email: @js($helpdeskUser->email),
                name: @js($helpdeskUser->name),
            });
        }
    });
    @endif
</script>
    @elseif ($helpdesk->provider === \App\Support\Helpdesk\HelpdeskSettings::PROVIDER_INTERCOM)
<script>
    window.intercomSettings = {
        api_base: 'https://api-iam.intercom.io',
        app_id: @js($helpdesk->websiteId),
        hide_default_launcher: @js($helpdesk->hideDefaultLauncher),
        @if ($helpdeskUser)
        user_id: @js((string) $helpdeskUser->id),
        name: @js($helpdeskUser->name),
        email: @js($helpdeskUser->email),
        @endif
    };
    (function () {
        var w = window;
        var ic = w.Intercom;
        if (typeof ic === 'function') {
            ic('reattach_activator');
            ic('update', w.intercomSettings);
        } else {
            var d = document;
            var i = function () { i.c(arguments); };
            i.q = [];
            i.c = function (args) { i.q.push(args); };
            w.Intercom = i;
            var l = function () {
                var s = d.createElement('script');
                s.type = 'text/javascript';
                s.async = true;
                s.src = 'https://widget.intercom.io/widget/' + encodeURIComponent(@js($helpdesk->websiteId));
                var x = d.getElementsByTagName('script')[0];
                x.parentNode.insertBefore(s, x);
            };
            if (document.readyState === 'complete') {
                l();
            } else {
                w.addEventListener('load', l, false);
            }
        }
    })();
</script>
    @elseif ($helpdesk->provider === \App\Support\Helpdesk\HelpdeskSettings::PROVIDER_TAWK)
<script>
    var Tawk_API = window.Tawk_API || {};
    window.Tawk_API = Tawk_API;
    var Tawk_LoadStart = new Date();
    @if ($helpdesk->hideDefaultLauncher)
    Tawk_API.onLoad = function () {
        if (typeof Tawk_API.hideWidget === 'function') {
            Tawk_API.hideWidget();
        }
    };
    @endif
    @if ($helpdeskUser)
    Tawk_API.visitor = {
        name: @js($helpdeskUser->name),
        email: @js($helpdeskUser->email),
    };
    @endif
    (function () {
        var s1 = document.createElement('script');
        var s0 = document.getElementsByTagName('script')[0];
        s1.async = true;
        s1.src = 'https://embed.tawk.to/' + @js($helpdesk->websiteId);
        s1.charset = 'UTF-8';
        s1.setAttribute('crossorigin', '*');
        s0.parentNode.insertBefore(s1, s0);
    })();
</script>
    @elseif ($helpdesk->provider === \App\Support\Helpdesk\HelpdeskSettings::PROVIDER_WIRED_SUPPORT)
        @php
            $wiredSupportPayload = $helpdesk->wiredSupportInitPayload($helpdeskUser);
        @endphp
        @if ($wiredSupportPayload !== null)
<script>
    (function () {
        var payload = @js($wiredSupportPayload);
        var init = function () {
            if (window.WiredSupport && typeof window.WiredSupport.init === 'function') {
                window.WiredSupport.init(payload);
            }
        };
        if (window.WiredSupport && typeof window.WiredSupport.init === 'function') {
            init();
            return;
        }
        var s = document.createElement('script');
        s.src = @js($helpdesk->baseUrl . '/widget.js');
        s.async = true;
        s.onload = init;
        (document.head || document.getElementsByTagName('head')[0]).appendChild(s);
    })();
</script>
        @endif
    @endif
@endif
