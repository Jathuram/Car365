<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1E293B; margin: 0; padding: 18px; }
        .header { border-bottom: 3px solid #181D23; padding-bottom: 10px; margin-bottom: 16px; }
        .brand { font-size: 18px; font-weight: bold; color: #181D23; }
        .accent { color: #343D48; }
        .muted { color: #64748B; font-size: 9.5px; }
        h2 { font-size: 14px; color: #181D23; margin: 12px 0 6px; border-bottom: 1px solid #CBD5E1; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #181D23; color: #FFFFFF; text-align: left; padding: 6px 8px; font-size: 9.5px; }
        td { padding: 6px 8px; border-bottom: 1px solid #E2E8F0; vertical-align: top; }
        .right { text-align: right; }
        .grid-table td { border: none; padding: 3px 6px 3px 0; }
        .box { border: 1px solid #CBD5E1; background: #F8FAFC; padding: 8px 10px; margin-top: 10px; border-radius: 4px; }
        .total-row td { font-weight: bold; background: #F1F5F9; border-top: 2px solid #181D23; }
        .sig-table { margin-top: 32px; }
        .sig-table td { border: none; width: 50%; padding-top: 26px; text-align: center; }
        .sig-line { border-top: 1px solid #334155; padding-top: 4px; width: 80%; margin: 0 auto; font-size: 10px; }
        .footer { position: fixed; bottom: 8px; left: 18px; right: 18px; border-top: 1px solid #E2E8F0; padding-top: 4px; font-size: 9px; color: #64748B; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <table class="grid-table">
            <tr>
                <td style="width: 60%;">
                    <div class="brand">{{ company_name() }}</div>
                    <div class="muted">{{ setting('company_address') }} | Tel: {{ setting('company_phone') }} | {{ setting('company_email') }}</div>
                    @if(setting('company_reg_no'))<div class="muted">Reg No: {{ setting('company_reg_no') }}</div>@endif
                </td>
                <td class="right" style="width: 40%;">
                    <div style="font-size: 15px; font-weight: bold; color: #181D23;">@yield('doc_title')</div>
                    <div class="muted">@yield('doc_meta')</div>
                </td>
            </tr>
        </table>
    </div>
    @yield('content')
    <div class="footer">
        Generated on {{ now()->format('d M Y H:i') }} ({{ config('app.timezone') }}) — {{ company_name() }} • All amounts in {{ currency_code() }}
    </div>
</body>
</html>
