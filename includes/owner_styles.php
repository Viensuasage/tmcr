<style>
/* Global Styles */
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
}

.content-wrapper {
    background: transparent;
    min-height: calc(100vh - 57px);
}

/* Card Enhancements */
.card {
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
    margin-bottom: 20px;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
}

.card-header {
    border-radius: 12px 12px 0 0;
    border-bottom: 1px solid #e9ecef;
    background: linear-gradient(#6495ED);
    color: white;
    padding: 15px 20px;
}

.card-header h3 {
    margin: 0;
    font-size: 1.2rem;
    font-weight: 600;
}

.card-title {
    color: white !important;
    font-weight: 600;
}

.card-body {
    padding: 20px;
}

/* Small Boxes (Statistics) */
.small-box {
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    overflow: hidden;
}

.small-box:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
}

.small-box .inner h3 {
    font-weight: 600;
    text-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.small-box .icon {
    transition: all 0.3s ease;
}

.small-box:hover .icon {
    transform: scale(1.1);
}

/* Buttons */
.btn {
    border-radius: 8px;
    padding: 10px 20px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.btn-primary {
    background: linear-gradient(#6495ED);
    border: none;
}

.btn-primary:hover {
    background: linear-gradient(#6495ED);
}

.btn-success {
    background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    border: none;
}

.btn-info {
    background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
    border: none;
}

.btn-warning {
    background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
    border: none;
}

.btn-danger {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    border: none;
}

/* Tables */
.table {
    background: white;
}

.table thead th {
    background: linear-gradient(#6495ED);
    color: white;
    border: none;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.85rem;
    letter-spacing: 0.5px;
}

.table-striped tbody tr:nth-of-type(odd) {
    background-color: rgba(102, 126, 234, 0.05);
}

.table-hover tbody tr:hover {
    background-color: rgba(102, 126, 234, 0.1);
    transition: all 0.3s ease;
}

/* Badges */
.badge {
    padding: 6px 12px;
    font-weight: 500;
    border-radius: 6px;
}

.badge-primary {
    background: linear-gradient(#6495ED);
}

.badge-success {
    background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
}

.badge-info {
    background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
}

.badge-warning {
    background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
}

.badge-danger {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
}

/* Form Controls */
.form-control {
    border-radius: 8px;
    border: 1px solid #ced4da;
    padding: 10px 15px;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
}

.form-group label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 8px;
}

/* Breadcrumb */
.breadcrumb {
    background: transparent;
    padding: 0;
}

.breadcrumb-item.active {
    color: #667eea;
}

/* Content Header */
.content-header h1 {
    font-size: 1.8rem;
    font-weight: 600;
    color: #2c3e50;
}

/* Alerts */
.alert {
    border-radius: 10px;
    border: none;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.alert-success {
    background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    color: white;
}

.alert-info {
    background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
    color: white;
}

.alert-warning {
    background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
    color: white;
}

.alert-danger {
    background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
    color: white;
}

/* Callout */
.callout {
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.callout-info {
    border-left-color: #667eea;
    border-left-width: 5px;
}

/* Animation */
@keyframes fadeIn {
    from { 
        opacity: 0; 
        transform: translateY(20px); 
    }
    to { 
        opacity: 1; 
        transform: translateY(0); 
    }
}

.animated-fadeIn {
    animation: fadeIn 0.5s ease-out;
}

/* Sidebar Customization */
.main-sidebar {
    box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
}

.sidebar-dark-primary .nav-sidebar > .nav-item > .nav-link.active {
    background: linear-gradient(#6495ED);
    box-shadow: 0 2px 10px rgba(102, 126, 234, 0.3);
}

/* Footer */
.main-footer {
    background: white;
    border-top: 1px solid #e9ecef;
    box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.05);
}

/* Loading Spinner */
.spinner-border {
    border-color: #667eea;
    border-right-color: transparent;
}

/* DataTables Custom Styling */
.dataTables_wrapper .dataTables_paginate .paginate_button.current {
    background: linear-gradient(#6495ED) !important;
    border-color: #667eea !important;
    color: white !important;
}

.dataTables_wrapper .dataTables_paginate .paginate_button:hover {
    background: linear-gradient(#6495ED) !important;
    border-color: #667eea !important;
    color: white !important;
}

/* Header Override - Force blue-purple gradient */
.main-header {
    background: linear-gradient(#6495ED) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
    box-shadow: 0 2px 10px rgba(102, 126, 234, 0.3) !important;
    width: 100% !important;
    border: none !important;
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    z-index: 1030 !important;
}

/* Override ALL possible navbar classes */
.navbar, .navbar-expand, .navbar-dark, .navbar-light, .navbar-white {
    background: linear-gradient(#6495ED) !important;
    border: none !important;
}

/* Ensure navbar container is blue-purple */
.navbar-container {
    background: linear-gradient(#6495ED) !important;
}

/* Force all navbar elements to be purple */
.navbar-brand, .navbar-nav, .navbar-toggler {
    background: transparent !important;
}

.main-header .navbar-nav .nav-link {
    color: white !important;
}

.main-header .navbar-nav .nav-link:hover {
    color: white !important;
    background: rgba(255, 255, 255, 0.1) !important;
}

.main-header .navbar-nav .nav-link:focus {
    color: white !important;
}

/* Override AdminLTE navbar styles */
.navbar-white {
    background: linear-gradient(#6495ED) !important;
}

.navbar-white .navbar-nav .nav-link {
    color: white !important;
}

.navbar-white .navbar-nav .nav-link:hover {
    color: white !important;
}

/* Force entire header area */
header, .main-header, nav.navbar {
    background: linear-gradient(#6495ED) !important;
}

/* Fix header positioning and z-index for all pages */
.main-header {
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    z-index: 1030 !important;
    width: 100% !important;
}

/* Adjust content wrapper to account for fixed header */
.content-wrapper {
    margin-top: 56px !important;
}

/* Fix sidebar z-index */
.main-sidebar {
    z-index: 1020 !important;
}

/* Mobile responsiveness for all pages */
@media (max-width: 767.98px) {
    .content-wrapper {
        margin-left: 0 !important;
        margin-top: 56px !important;
    }
    
    .main-sidebar {
        position: fixed !important;
        top: 56px !important;
        left: -250px !important;
        width: 250px !important;
        height: calc(100vh - 56px) !important;
        z-index: 1020 !important;
        transition: left 0.3s ease !important;
    }
    
    .sidebar-open .main-sidebar {
        left: 0 !important;
    }
    
    .sidebar-open::before {
        content: '';
        position: fixed;
        top: 56px;
        left: 0;
        width: 100%;
        height: calc(100vh - 56px);
        background: rgba(0, 0, 0, 0.5);
        z-index: 1010;
    }
}

/* Ensure hamburger menu is clickable on all pages */
[data-widget="pushmenu"] {
    cursor: pointer !important;
    z-index: 1031 !important;
}

[data-widget="pushmenu"]:hover {
    background: rgba(255, 255, 255, 0.1) !important;
}

/* Additional overrides for complete coverage */
.navbar .navbar-nav .nav-link {
    color: white !important;
}

.navbar .navbar-nav .nav-link:hover {
    color: white !important;
}

.navbar .navbar-nav .nav-link:focus {
    color: white !important;
}

/* Responsive */
@media (max-width: 768px) {
    .content-header h1 {
        font-size: 1.5rem;
    }
    
    .card-body {
        padding: 15px;
    }
}
</style>
