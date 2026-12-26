<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            width: 297mm;
            height: 210mm;
            background-color: #f7f4e6;
            color: #153b2a;
            font-family: Georgia, "DejaVu Serif", serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .page {
            position: relative;
            width: 297mm;
            height: 210mm;
            padding: 0;
            background: #fbf9ef;
            overflow: hidden;
        }

        /* Deep Forest Green Corner Accents */
        .corner {
            position: absolute;
            width: 48mm;
            height: 48mm;
            z-index: 1;
        }
        .corner-tl {
            top: 0; left: 0;
            border-top: 15mm solid #0e3b28;
            border-left: 15mm solid #0e3b28;
            background: linear-gradient(135deg, #c49d3b 0%, #c49d3b 15%, transparent 16%);
        }
        .corner-tr {
            top: 0; right: 0;
            border-top: 15mm solid #0e3b28;
            border-right: 15mm solid #0e3b28;
            background: linear-gradient(225deg, #c49d3b 0%, #c49d3b 15%, transparent 16%);
        }
        .corner-bl {
            bottom: 0; left: 0;
            border-bottom: 15mm solid #0e3b28;
            border-left: 15mm solid #0e3b28;
            background: linear-gradient(45deg, #c49d3b 0%, #c49d3b 15%, transparent 16%);
        }
        .corner-br {
            bottom: 0; right: 0;
            border-bottom: 15mm solid #0e3b28;
            border-right: 15mm solid #0e3b28;
            background: linear-gradient(315deg, #c49d3b 0%, #c49d3b 15%, transparent 16%);
        }

        /* Border Framing (A4 Landscape Outer & Inner Borders) */
        .outer-border {
            position: absolute;
            top: 7mm;
            right: 7mm;
            bottom: 7mm;
            left: 7mm;
            border: 4.5pt solid #0e3b28;
            z-index: 2;
        }

        .inner-border {
            position: absolute;
            top: 10.5mm;
            right: 10.5mm;
            bottom: 10.5mm;
            left: 10.5mm;
            border: 1.5pt solid #c49d3b;
            z-index: 2;
        }

        /* Content Container */
        .content {
            position: absolute;
            top: 15mm;
            right: 15mm;
            bottom: 15mm;
            left: 15mm;
            z-index: 10;
            padding: 2mm 15mm;
            text-align: center;
        }

        /* Brand / Organization Logo */
        .brand-section {
            margin: 0 auto 3mm;
            text-align: center;
        }

        .brand-table {
            margin: 0 auto;
            border-collapse: collapse;
        }

        .brand-logo-img {
            width: 32px;
            height: 34px;
            vertical-align: middle;
        }

        .brand-text {
            vertical-align: middle;
            text-align: left;
            padding-left: 8px;
        }

        .brand-title {
            margin: 0;
            font-size: 14pt;
            font-weight: bold;
            color: #143b2a;
            letter-spacing: 1px;
            line-height: 1.1;
        }

        .brand-sub {
            margin: 1px 0 0;
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 7.5pt;
            font-weight: bold;
            color: #5a5d52;
            letter-spacing: 1.5px;
            line-height: 1;
        }

        /* Main Heading (Arch-free, universally PDF-compatible styling) */
        .main-title {
            margin: 3mm 0 1mm;
            font-size: 26pt;
            font-weight: bold;
            color: #143b2a;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .sub-title {
            margin: 0 0 3mm;
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 9.5pt;
            font-weight: bold;
            color: #c49d3b;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }

        /* Ornate Decorative Divider */
        .divider {
            width: 160px;
            height: 12px;
            margin: 0 auto 3mm;
            background: radial-gradient(circle, #c49d3b 2px, transparent 3px);
            border-top: 1px solid #c49d3b;
            position: relative;
        }
        .divider::after {
            content: "♦";
            color: #c49d3b;
            font-size: 10pt;
            position: absolute;
            top: -7px;
            left: 50%;
            margin-left: -6px;
            background: #fbf9ef;
            padding: 0 6px;
        }

        .recipient-intro {
            margin: 0 0 2mm;
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 10pt;
            color: #4a514b;
            font-style: italic;
        }

        /* Recipient Name (Beautiful Script style with gold accent line) */
        .recipient-name {
            margin: 0 auto 4mm;
            font-family: "Edwardian Script ITC", "Brush Script MT", Georgia, cursive;
            font-size: 32pt;
            font-style: italic;
            color: #143b2a;
            border-bottom: 1.5px solid #c49d3b;
            display: inline-block;
            padding: 0 30px 2px;
            line-height: 1.1;
        }

        .appreciation-msg {
            margin: 0 auto 4mm;
            max-width: 620px;
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 9pt;
            color: #333d36;
            line-height: 1.45;
        }

        /* Notched Details Box (PDF-friendly CSS with clipped corners) */
        .details-container {
            width: 520px;
            margin: 0 auto 5mm;
            border: 1.5px solid #c49d3b;
            background: #fdfcf7;
            padding: 8px 16px;
            border-radius: 4px;
            box-shadow: inset 0 0 0 2px #f4edd4;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 8.5pt;
            color: #1d2e25;
        }

        .details-table td {
            padding: 2px 0;
            vertical-align: middle;
        }

        .label-bold {
            font-weight: bold;
            color: #143b2a;
        }

        .val-bold {
            font-weight: bold;
            color: #c49d3b;
        }

        /* Signatures & Seal Section */
        .bottom-section {
            width: 100%;
            margin-top: 4mm;
            border-collapse: collapse;
        }

        .bottom-section td {
            width: 36%;
            vertical-align: bottom;
            text-align: center;
        }

        .bottom-section td.seal-col {
            width: 28%;
            vertical-align: middle;
        }

        .sig-role {
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 9pt;
            font-weight: bold;
            color: #143b2a;
            margin-bottom: 2px;
        }

        .sig-space {
            height: 32px;
            font-family: "Brush Script MT", "Edwardian Script ITC", cursive;
            font-size: 15pt;
            font-style: italic;
            color: #1d2e25;
            line-height: 32px;
        }

        .sig-line {
            width: 160px;
            margin: 0 auto 3px;
            border-top: 1px solid #c49d3b;
        }

        .sig-desc {
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 7.2pt;
            color: #5d635c;
        }

        /* Official Gold Medal Seal */
        .seal-box {
            width: 76px;
            height: 76px;
            margin: 0 auto;
            border-radius: 50%;
            border: 2px dashed #b99b4d;
            background: #fdfcf3;
            box-shadow: 0 0 0 3px #c49d3b;
            padding-top: 10px;
            text-align: center;
            position: relative;
        }

        .seal-text-top {
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 5pt;
            font-weight: bold;
            color: #8e7333;
            letter-spacing: 0.5px;
        }

        .seal-center {
            font-size: 10pt;
            font-weight: bold;
            color: #143b2a;
            margin: 3px 0;
            letter-spacing: 0.5px;
        }

        .seal-text-bot {
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 5pt;
            font-weight: bold;
            color: #8e7333;
            letter-spacing: 0.5px;
        }

        /* Bottom Band */
        .footer-banner {
            position: absolute;
            left: 30mm;
            right: 30mm;
            bottom: 12mm;
            border: 1px solid #c49d3b;
            background: #fdfbf2;
            padding: 3px 0;
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 7.5pt;
            font-weight: bold;
            color: #143b2a;
            letter-spacing: 1px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="page">
        <!-- Borders and Corners -->
        <div class="corner corner-tl"></div>
        <div class="corner corner-tr"></div>
        <div class="corner corner-bl"></div>
        <div class="corner corner-br"></div>
        <div class="outer-border"></div>
        <div class="inner-border"></div>

        <!-- Certificate Content -->
        <div class="content">
            <!-- Header Logo and Brand -->
            <div class="brand-section">
                <table class="brand-table">
                    <tr>
                        <td>
                            <svg class="brand-logo-img" viewBox="0 0 48 52" xmlns="http://www.w3.org/2000/svg">
                                <path d="M24 2 44 10v15c0 12-8 20-20 25C12 45 4 37 4 25V10L24 2Z" fill="#c49d3b"/>
                                <path d="M24 5 41 12v13c0 10-7 17-17 21C14 42 7 35 7 25V12L24 5Z" fill="#fbf9ef"/>
                                <path d="M24 38V19m0 12c-7 0-11-4-11-11 7 0 11 3 11 11Zm0-5c0-7 4-11 11-11 0 7-4 11-11 11Z" fill="none" stroke="#143b2a" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"/>
                            </svg>
                        </td>
                        <td class="brand-text">
                            <p class="brand-title">FOUNDATION</p>
                            <p class="brand-subtitle">ASSISTANCE SYSTEM</p>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- Titles -->
            <h1 class="main-title">Certificate of Appreciation</h1>
            <p class="sub-title">FOR SUPPORTING {{ strtoupper($projectName) }}</p>

            <div class="divider"></div>

            <p class="recipient-intro">This certificate is proudly awarded to</p>

            <!-- Recipient -->
            <div>
                <p class="recipient-name">{{ $donorName }}</p>
            </div>

            <p class="appreciation-msg">
                In grateful recognition of your generous contribution and dedication to the community,<br>
                helping provide essential educational resources and supplies to those in need.
            </p>

            <!-- Verified Contribution Box -->
            <div class="details-container">
                <table class="details-table">
                    <tr>
                        <td colspan="2" style="text-align: center; padding-bottom: 4px;">
                            <span class="label-bold">PROJECT:</span>
                            <span class="val-bold">{{ $projectName }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" style="text-align: center; padding-bottom: 4px;">
                            <span class="label-bold">CONTRIBUTION VALUE:</span>
                            <span class="val-bold">MMK {{ number_format((float) $amount, 2) }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" style="text-align: center; padding: 4px 0;">
                            <span class="label-bold">DONATION ALLOCATION</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="text-align: left; width: 50%; padding-bottom: 4px;">
                            <span class="label-bold">PROJECT FUND:</span><br>
                            <span class="val-bold">MMK {{ number_format((float) $allocation['project_fund_amount'], 2) }} ({{ $allocation['project_fund_percentage'] }}%)</span>
                        </td>
                        <td style="text-align: right; width: 50%; padding-bottom: 4px;">
                            <span class="label-bold">GENERAL SUPPORT:</span><br>
                            <span class="val-bold">MMK {{ number_format((float) $allocation['general_support_amount'], 2) }} ({{ $allocation['general_support_percentage'] }}%)</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="text-align: left; width: 50%;">
                            <span class="label-bold">CERTIFICATE NO:</span>
                            <span>{{ $certificateNumber }}</span>
                        </td>
                        <td style="text-align: right; width: 50%;">
                            <span class="label-bold">DATE:</span>
                            <span>{{ $issuedAt->format('F j, Y') }}</span>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- Signatures and Seal -->
            <table class="bottom-section">
                <tr>
                    <td>
                        <div class="sig-role">{{ $authorizedSignerRole }}</div>
                        <div class="sig-space">{{ $authorizedSignerName }}</div>
                        <div class="sig-line"></div>
                        <div class="sig-desc">{{ $authorizedSignerRole }} • Foundation Assistance System</div>
                    </td>
                    <td class="seal-col">
                        <div class="seal-box">
                            <div class="seal-text-top">FOUNDATION ASSISTANCE</div>
                            <div class="seal-center">FAS</div>
                            <div class="seal-text-bot">DONATION VERIFIED</div>
                        </div>
                    </td>
                    <td>
                        <div class="sig-role">Project Director</div>
                        <div class="sig-space">&nbsp;</div>
                        <div class="sig-line"></div>
                        <div class="sig-desc">Project Director • Foundation Assistance System</div>
                    </td>
                </tr>
            </table>

            <!-- Footer Bar -->
            <div class="footer-banner">
                FOUNDATION ASSISTANCE SYSTEM &nbsp;•&nbsp; SUPPORTING COMMUNITIES THROUGH EDUCATION
            </div>
        </div>
    </div>
</body>
</html>
