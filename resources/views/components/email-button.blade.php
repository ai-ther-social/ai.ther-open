@props(['href'])
<table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:26px 0 4px;">
    <tr>
        <td style="padding:0 4px 4px 0;">
            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="background:#3A2444;border:2px solid #3A2444;border-radius:10px;">
                <tr>
                    <td>
                        <a href="{{ $href }}" style="display:inline-block;transform:translate(-4px,-4px);padding:13px 20px;background:#C4276B;border:2px solid #3A2444;border-radius:8px;color:#FFFDF9;font-size:15px;line-height:20px;font-weight:700;text-decoration:none;">{{ $slot }} &rarr;</a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
