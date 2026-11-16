<?php include('assets/header.php');

// error_reporting(E_ALL); 
// ini_set('display_errors', 1);

if (isset($_GET['Massage'])) {
    $message = $_GET['Massage'];
    echo "<script>alert('$message')</script>";
}

?>
<!DOCTYPE html>
<html class="loading" lang="en" data-textdirection="ltr">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta name="description" content="Vuexy admin template with Bootstrap 5">
    <meta name="keywords" content="admin template, dashboard template, web app">
    <meta name="author" content="PIXINVENT">
    <title><?php
            include('title.php');
            echo $pageTitle
            ?></title>
    <link rel="apple-touch-icon" href="app-assets/images/ico/apple-icon-120.html">
    <link rel="shortcut icon" type="image/x-icon" href="app-assets/images/ico/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- BEGIN: Vendor CSS-->
    <link rel="stylesheet" type="text/css" href="app-assets/vendors/css/vendors.min.css">
    <!-- END: Vendor CSS-->

    <!-- BEGIN: Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="app-assets/css/bootstrap-extended.min.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/colors.min.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/components.min.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/themes/dark-layout.min.css">
    <link rel="stylesheet" type="text/css" href="app-assets/css/themes/semi-dark-layout.min.css">

    <!-- BEGIN: DataTables Bootstrap 5 CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

    <!-- BEGIN: Page CSS-->
    <link rel="stylesheet" type="text/css" href="app-assets/css/core/menu/menu-types/vertical-menu.min.css">
    <!-- END: Page CSS-->

    <!-- BEGIN: Custom CSS-->
    <link rel="stylesheet" type="text/css" href="assets/css/style.css">
    <!-- END: Custom CSS-->

<style>
.form-check {
    margin-bottom: 6px;
}

#summaryTable tbody td,
#summaryTable thead th {
    padding: 12px 10px;
    line-height: 1.4;
    vertical-align: middle;
}

/* Smooth horizontal scrolling and clean pills styling */
.date-pills-scroll {
    display: flex;
    flex-wrap: nowrap;
    overflow-x: auto;
    gap: 8px;
    padding: 4px 2px;
    scrollbar-width: thin;
}
.date-pills-scroll::-webkit-scrollbar {
    height: 5px;
}
.date-pills-scroll::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}
.traffic-date-pill {
    display: inline-flex;
    align-items: center;
    background-color: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 50rem;
    padding: 3px 10px 3px 8px;
    font-size: 12px;
    white-space: nowrap;
    flex-shrink: 0;
}
</style>
</head>

<body class="vertical-layout vertical-menu-modern semi-dark-layout 12-columns navbar-floating footer-static " data-open="click" data-menu="vertical-menu-modern" data-col="12-columns" data-layout="semi-dark-layout">

    <!-- BEGIN: Main Menu-->
    <?php include('assets/Site_Bar.php') ?>
    <!-- END: Main Menu-->

    <!-- BEGIN: Content-->
    <div class="app-content content">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper">
            <div class="content-header row">
                <div class="content-header-left col-md-9 col-12 mb-2">
                    <div class="row breadcrumbs-top">
                        <div class="col-12">
                        </div>
                    </div>
                </div>
            </div>
            <div class="content-body">
                <!-- Zero configuration table -->
                <section id="basic-datatable">
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="card border-0 shadow-sm rounded-4">
                                <div class="card-header bg-transparent pb-0">
                                    <h4 class="card-title fw-bold text-dark">Order Summary & Traffic Analytics</h4>
                                </div>

                                <div class="card-content">
                                    <div class="card-body card-dashboard">
                                        <div class="table-responsive">
                                            <table id="summaryTable" class="table table-hover align-middle">
                                                <thead class="table-light text-center text-uppercase fs-7">
                                                    <tr>
                                                        <th>Sno</th>
                                                        <th>Resturant</th>
                                                        <th>Products</th>
                                                        <th>iOS Clicks</th>
                                                        <th>Android Clicks</th>
                                                        <th>Web Clicks</th>
                                                        <th>Total Orders</th>
                                                        <th>Total Amount</th>
                                                        <th>Savings</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="text-center">

                                                </tbody>
                                                <tfoot class="table-light text-center text-uppercase fs-7">
                                                    <tr>
                                                        <th>Sno</th>
                                                        <th>Resturant</th>
                                                        <th>Products</th>
                                                        <th>iOS Clicks</th>
                                                        <th>Android Clicks</th>
                                                        <th>Web Clicks</th>
                                                        <th>Total Orders</th>
                                                        <th>Total Amount</th>
                                                        <th>Savings</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </tfoot>
                                            </table>

                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

        </div>

    </div>
    <!-- END: Content-->

    <!-- TRAFFIC ANALYTICS MODAL (Clean White UI) -->
    <div class="modal fade" id="trafficModal" tabindex="-1" aria-labelledby="trafficModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                
                <!-- Header -->
                <div class="modal-header bg-white px-4 py-3 border-bottom">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="trafficModalLabel">
                            <i class="feather icon-bar-chart-2 text-primary me-2"></i> Traffic Source Analytics
                        </h5>
                        <small class="text-muted" id="modalRestaurantName">Restaurant: <span class="fw-semibold text-primary">-</span></small>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <!-- Body -->
                <div class="modal-body p-4 bg-white">
                    
                    <!-- Top Summary KPIs -->
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-md-4">
                            <div class="p-3 border rounded-3 bg-white shadow-sm text-center h-100">
                                <span class="text-muted text-uppercase fw-semibold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Total Clicks</span>
                                <h3 class="fw-bold text-primary mb-0" id="kpiTotalClicks">0</h3>
                            </div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="p-3 border rounded-3 bg-white shadow-sm text-center h-100">
                                <span class="text-muted text-uppercase fw-semibold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Active Campaigns</span>
                                <h3 class="fw-bold text-success mb-0" id="kpiActiveCampaigns">0</h3>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="p-3 border rounded-3 bg-white shadow-sm text-center h-100">
                                <span class="text-muted text-uppercase fw-semibold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">Top Source</span>
                                <h5 class="fw-bold text-dark mb-0 mt-1 text-truncate" id="kpiTopSource">-</h5>
                            </div>
                        </div>
                    </div>

                    <!-- Section Title -->
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="text-uppercase text-muted fw-bold small mb-0" style="letter-spacing: 0.8px;">Campaign & Source Breakdown (Last 30 Days)</h6>
                    </div>

                    <!-- Campaign Cards List -->
                    <div id="trafficCardsContainer" class="d-flex flex-column gap-3">
                        <!-- Dynamic cards inserted via JS -->
                    </div>
                </div>

                <!-- Footer -->
                <div class="modal-header bg-white px-4 py-3 border-top justify-content-end">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-4 rounded-pill" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="sidenav-overlay"></div>
    <div class="drag-target"></div>

    <!-- BEGIN: Vendor JS-->
    <script src="app-assets/vendors/js/vendors.min.js"></script>
    <!-- END Vendor JS-->

    <!-- BEGIN: Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- BEGIN: DataTables JS -->
    <script src="app-assets/vendors/js/tables/datatable/pdfmake.min.js"></script>
    <script src="app-assets/vendors/js/tables/datatable/vfs_fonts.js"></script>
    <script src="app-assets/vendors/js/tables/datatable/datatables.min.js"></script>
    <script src="app-assets/vendors/js/tables/datatable/datatables.buttons.min.js"></script>
    <script src="app-assets/vendors/js/tables/datatable/buttons.html5.min.js"></script>
    <script src="app-assets/vendors/js/tables/datatable/buttons.print.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <!-- END: Page Vendor JS-->

    <!-- BEGIN: Theme JS-->
    <script src="app-assets/js/core/app-menu.min.js"></script>
    <script src="app-assets/js/core/app.min.js"></script>
    <script src="app-assets/js/scripts/components.min.js"></script>
    <script src="app-assets/js/scripts/customizer.min.js"></script>
    <script src="app-assets/js/scripts/footer.min.js"></script>
    <!-- END: Theme JS-->

    <script>
$(document).ready(function () {

    const API_BASE_URL = "<?= $BASE_URL ?>";

    var table = $('#summaryTable').DataTable({
        dom: '<"d-flex justify-content-between align-items-center mb-3"<"d-flex"f><"d-flex gap-1"B>>rtip',
        buttons: [
            {
                extend: 'excelHtml5',
                text: 'Excel',
                className: 'btn btn-sm btn-primary mb-0'
            },
            {
                extend: 'csvHtml5',
                text: 'CSV',
                className: 'btn btn-sm btn-primary mb-0'
            },
            {
                extend: 'pdfHtml5',
                text: 'PDF',
                className: 'btn btn-sm btn-primary mb-0'
            }
        ],
        processing: true,
        pageLength: 100,
        lengthMenu: [[10, 25, 50, 100, 200], [10, 25, 50, 100, 200]]
    });

    $('.dataTables_filter input')
        .addClass('form-control form-control-sm')
        .attr('placeholder', 'Search restaurant...')
        .css({
            'width': '250px',
            'display': 'inline-block',
            'margin-bottom': '0'
        });

    $.ajax({
        url: API_BASE_URL + '/API/orders_report.php',
        type: 'POST',
        dataType: 'json',
        success: function (res) {

            let summary = res.data;
            let i = 1;

            table.clear();

            summary.forEach(function (item) {

                let name = item.name ?? '-';
                let saving = parseFloat(((item.total_amount ?? 0) * 0.30).toFixed(2));
      
                let nameHtml = name;
                if (item.live_link && item.live_link !== '' && item.live_link !== 'NULL') {
                    nameHtml = '<a href="' + item.live_link + '" target="_blank" class="text-primary fw-bold text-decoration-none">' + name + ' <i class="feather icon-external-link small ms-1"></i></a>';
                }

                let activeProducts = [];

                if (item.has_pos == 1 || item.has_pos == true || item.pos == 1) {
                    activeProducts.push('<span class="badge rounded-pill bg-primary-subtle text-primary me-1"><i class="feather icon-monitor me-1"></i>POS</span>');
                }
                if (item.has_app == 1 || item.has_app == true || item.app == 1) {
                    activeProducts.push('<span class="badge rounded-pill bg-success-subtle text-success me-1"><i class="feather icon-smartphone me-1"></i>App</span>');
                }
                if (item.has_web == 1 || item.has_web == true || item.web == 1) {
                    activeProducts.push('<span class="badge rounded-pill bg-info-subtle text-info me-1"><i class="feather icon-globe me-1"></i>Web</span>');
                }

                let productsHtml = activeProducts.length > 0 
                    ? activeProducts.join(' ') 
                    : '<span class="badge rounded-pill bg-secondary-subtle text-secondary">None</span>';

                // --- TRAFFIC SOURCE PARSING & ICON-ONLY ACTION BUTTON ---
                let rawTrafficData = item.traffic_source;
                let parsedTrafficObj = {};

                try {
                    if (rawTrafficData) {
                        parsedTrafficObj = (typeof rawTrafficData === 'string') ? JSON.parse(rawTrafficData) : rawTrafficData;
                    }
                } catch (e) {
                    parsedTrafficObj = {};
                }

                let trafficJsonString = encodeURIComponent(JSON.stringify(parsedTrafficObj));

                let actionHtml = `
                    <button class="btn btn-sm btn-primary rounded-circle p-2 view-traffic-modal shadow-sm" 
                            style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center;"
                            data-restaurant="${name.replace(/"/g, '&quot;')}" 
                            data-traffic="${trafficJsonString}"
                            title="View Analytics">
                        <i class="feather icon-bar-chart-2" style="font-size: 14px;"></i>
                    </button>
                `;
                // ------------------------------------------------------

                table.row.add([
                    i++,
                    nameHtml,
                    productsHtml,
                    item.ios_clicks ?? 0,
                    item.android_clicks ?? 0,
                    item.web_clicks ?? 0,
                    item.total_orders ?? 0,
                    item.total_amount ?? 0,
                    saving,
                    actionHtml
                ]);

            });

            table.draw();
        },
        error: function () {
            $('#summaryTable tbody').html(
                '<tr><td colspan="10" class="text-center text-danger">Failed to load summary</td></tr>'
            );
        }
    });

    // Professional Modal Click Handler (Clean White Cards UI with Last 30 Days Limit)
    $(document).on('click', '.view-traffic-modal', function () {
        let restaurantName = $(this).data('restaurant');
        let encodedTraffic = $(this).data('traffic');
        let trafficData = JSON.parse(decodeURIComponent(encodedTraffic));

        $('#modalRestaurantName span').text(restaurantName);

        let totalClicksAll = 0;
        let totalCampaigns = Object.keys(trafficData).length;
        let platformTotals = {};
        let cardsHtml = '';

        function getPlatformStyle(srcName) {
            let lower = srcName.toLowerCase();
            if (lower.includes('facebook') || lower === 'fb') {
                return { badge: 'bg-primary', border: 'border-primary', icon: 'icon-facebook', label: 'Facebook' };
            } else if (lower.includes('instagram') || lower === 'ig') {
                return { badge: 'bg-danger', border: 'border-danger', icon: 'icon-instagram', label: 'Instagram' };
            } else if (lower.includes('tiktok')) {
                return { badge: 'bg-dark', border: 'border-dark', icon: 'icon-video', label: 'TikTok' };
            } else {
                return { badge: 'bg-info', border: 'border-info', icon: 'icon-globe', label: srcName.toUpperCase() };
            }
        }

        for (let rawKey in trafficData) {
            let dateCounts = trafficData[rawKey];
            
            let parts = rawKey.split('|').map(p => p.trim());
            let platformRaw = parts[0] || 'Direct';
            let medium = '-';
            let campaign = '-';
            let content = '-';

            parts.slice(1).forEach(part => {
                if (part.startsWith('med:')) medium = part.replace('med:', '');
                if (part.startsWith('cmp:')) campaign = part.replace('cmp:', '');
                if (part.startsWith('cnt:')) content = part.replace('cnt:', '');
            });

            let style = getPlatformStyle(platformRaw);
            let campaignTotal = 0;
            let datePillsHtml = '';

            // Sort descending and take only the last 30 days (.slice(0, 30))
            let sortedDates = Object.keys(dateCounts).sort().reverse().slice(0, 30);
            
            sortedDates.forEach(date => {
                let count = parseInt(dateCounts[date]) || 0;
                campaignTotal += count;
                totalClicksAll += count;

                datePillsHtml += `
                    <div class="traffic-date-pill shadow-sm">
                        <i class="feather icon-calendar text-muted me-1" style="font-size: 11px;"></i>
                        <span class="text-secondary fw-semibold me-1">${date}</span>
                        <span class="badge rounded-pill bg-success px-1.5 py-0.5" style="font-size: 10px;">${count}</span>
                    </div>
                `;
            });

            platformTotals[style.label] = (platformTotals[style.label] || 0) + campaignTotal;

            cardsHtml += `
                <div class="card border shadow-sm mb-0 rounded-3" style="border-left: 4px solid !important;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                            <div>
                                <span class="badge ${style.badge} me-2">
                                    <i class="feather ${style.icon} me-1"></i>${style.label}
                                </span>
                                <span class="fw-bold text-dark" style="font-size: 14px;">
                                    ${campaign !== 'none' && campaign !== '-' ? campaign : 'Organic / Direct'}
                                </span>
                            </div>
                            <div class="text-end">
                                <span class="text-muted small me-1">Total Clicks:</span>
                                <span class="badge bg-primary-subtle text-primary fs-6 fw-bold">${campaignTotal}</span>
                            </div>
                        </div>

                        <div class="row g-2 text-muted small mb-2 pb-2 border-bottom">
                            <div class="col-sm-6">
                                <i class="feather icon-layers me-1"></i> <strong>Adset / Content:</strong> ${content !== 'none' ? content : '-'}
                            </div>
                            <div class="col-sm-6">
                                <i class="feather icon-hash me-1"></i> <strong>Campaign ID:</strong> ${medium !== 'none' ? medium : '-'}
                            </div>
                        </div>

                        <div>
                            <small class="text-muted d-block mb-1 fw-semibold">Daily Breakdown (Last 30 Days):</small>
                            <div class="date-pills-scroll">
                                ${datePillsHtml}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        let topSource = Object.keys(platformTotals).sort((a,b) => platformTotals[b] - platformTotals[a])[0] || '-';

        $('#kpiTotalClicks').text(totalClicksAll);
        $('#kpiActiveCampaigns').text(totalCampaigns);
        $('#kpiTopSource').text(topSource);

        if (cardsHtml === '') {
            cardsHtml = '<div class="text-center text-muted py-4">No traffic records found.</div>';
        }

        $('#trafficCardsContainer').html(cardsHtml);

        var myModal = new bootstrap.Modal(document.getElementById('trafficModal'));
        myModal.show();
    });

});
    </script>

</body>

</html>