<style>
    @page { margin: 22px; }

    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 10px;
        line-height: 1.3;
        color: #000;
    }

    .header {
        text-align: center;
        margin-bottom: 12px;
        padding-bottom: 8px;
        border-bottom: 2px solid #000;
    }

    .client-logo { max-width: 130px; max-height: 60px; }

    .client-name { font-size: 12px; font-weight: bold; text-transform: uppercase; }

    .title {
        font-size: 14px;
        font-weight: bold;
        text-transform: uppercase;
        margin-top: 6px;
    }

    .meta { margin-bottom: 8px; font-size: 11px; }
    .meta strong { font-weight: bold; }

    table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }

    th {
        background-color: #ecf0f1;
        font-weight: bold;
        padding: 5px 4px;
        border: 1px solid #34495e;
        text-align: center;
        vertical-align: middle;
        font-size: 9px;
    }

    td {
        padding: 4px;
        border: 1px solid #34495e;
        font-size: 9px;
        vertical-align: middle;
    }

    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .text-muted { color: #777; }
    .bold { font-weight: bold; }

    tr.total-row td {
        background-color: #ecf0f1;
        font-weight: bold;
    }

    tr.absence td { background-color: #fdecea; }

    /* Le CDC impose une nouvelle page par personnel. */
    .employee-block { page-break-after: always; }
    .employee-block:last-child { page-break-after: auto; }

    .summary {
        margin-top: 10px;
        border: 1px solid #34495e;
        padding: 8px;
        font-size: 10px;
    }

    .summary-line { margin-bottom: 3px; }
    .summary-total { font-size: 12px; font-weight: bold; border-top: 1px solid #34495e; padding-top: 5px; margin-top: 5px; }

    .footer-note { margin-top: 10px; font-size: 8px; color: #777; text-align: right; }
</style>
