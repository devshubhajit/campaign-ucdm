<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>@yield('doc-title', 'Progress Report')</title>
    <style>
        @page {
            margin: 116px 34px 58px 34px;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5px;
            line-height: 1.55;
            color: #1e293b;
        }

        p {
            margin: 0;
        }

        /* ── Running header ── */
        .runhead {
            position: fixed;
            top: -100px;
            left: 0;
            width: 100%;
            height: 84px;
        }

        .runhead__band {
            background-color: #0f766e;
            border-radius: 12px;
            padding: 11px 16px;
            color: #ffffff;
        }

        .runhead__grid {
            width: 100%;
            border-collapse: collapse;
        }

        .runhead__grid td {
            vertical-align: middle;
            padding: 0;
        }

        .runhead__mark {
            width: 34px;
            height: 34px;
            background-color: #14b8a6;
            border-radius: 9px;
            color: #ffffff;
            font-size: 12px;
            font-weight: bold;
            text-align: center;
            line-height: 34px;
        }

        .runhead__mark-cell {
            width: 46px;
        }

        .runhead__title {
            font-size: 14px;
            font-weight: bold;
            color: #ffffff;
            letter-spacing: 0.01em;
        }

        .runhead__sub {
            font-size: 8px;
            color: #a7f3ef;
            text-transform: uppercase;
            letter-spacing: 0.09em;
            padding-top: 2px;
        }

        .runhead__meta {
            text-align: right;
        }

        .runhead__meta-label {
            font-size: 7.5px;
            text-transform: uppercase;
            letter-spacing: 0.11em;
            color: #a7f3ef;
        }

        .runhead__meta-value {
            font-size: 9px;
            font-weight: bold;
            color: #ffffff;
        }

        .runhead__accent {
            height: 3px;
            width: 100%;
            margin-top: 7px;
            background-color: #14b8a6;
            border-radius: 999px;
        }

        /* The running footer (rule, credit line and page numbers) is stamped
           onto every page by the canvas, since dompdf has no page counter. */

        /* ── Shared blocks ── */
        .section {
            margin-bottom: 16px;
        }

        .section__title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #0f766e;
            padding-bottom: 6px;
        }

        .muted {
            color: #64748b;
        }

        .note {
            background-color: #f0fdfa;
            border: 1px solid #99f6e4;
            border-left: 3px solid #14b8a6;
            border-radius: 8px;
            padding: 8px 11px;
            font-size: 8.5px;
            color: #115e59;
        }
    </style>
    @yield('styles')
</head>
<body>
    <div class="runhead">
        <div class="runhead__band">
            <table class="runhead__grid">
                <tr>
                    <td class="runhead__mark-cell">
                        <div class="runhead__mark">CF</div>
                    </td>
                    <td>
                        <div class="runhead__title">@yield('head-title', 'Progress Report')</div>
                        <div class="runhead__sub">Campaign Finder &middot; Government Admin Portal</div>
                    </td>
                    <td class="runhead__meta">
                        <div class="runhead__meta-label">Generated</div>
                        <div class="runhead__meta-value">{{ $generatedAt }}</div>
                    </td>
                </tr>
            </table>
        </div>
        <div class="runhead__accent"></div>
    </div>

    @yield('body')
</body>
</html>
