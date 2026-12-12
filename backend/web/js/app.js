(function () {
    'use strict';

    // ---------------------------------------------------------------------
    // Sidebar: desktop collapse state + mobile off-canvas navigation.
    // ---------------------------------------------------------------------
    var root = document.documentElement;
    var sidebar = document.getElementById('dmsSidebar');
    var backdrop = document.getElementById('dmsSidebarBackdrop');
    var mobileToggle = document.getElementById('dmsSidebarToggle');
    var mobileClose = document.getElementById('dmsSidebarClose');
    var collapseToggle = document.getElementById('dmsSidebarCollapse');
    var desktopQuery = window.matchMedia('(min-width: 992px)');

    function isCollapsed() {
        return root.classList.contains('dms-sidebar-collapsed');
    }

    function setCollapsed(collapsed) {
        root.classList.toggle('dms-sidebar-collapsed', collapsed);
        if (collapseToggle) {
            collapseToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            collapseToggle.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        }
        try {
            window.localStorage.setItem('dms.sidebar', collapsed ? 'collapsed' : 'expanded');
        } catch (error) {
            // Storage can be unavailable in private browsing; the toggle still works.
        }
    }

    if (collapseToggle) {
        collapseToggle.setAttribute('aria-expanded', isCollapsed() ? 'false' : 'true');
        collapseToggle.addEventListener('click', function () {
            setCollapsed(!isCollapsed());
        });
    }

    function openMobileSidebar() {
        document.body.classList.add('dms-sidebar-open');
        if (mobileToggle) {
            mobileToggle.setAttribute('aria-expanded', 'true');
        }
    }

    function closeMobileSidebar() {
        document.body.classList.remove('dms-sidebar-open');
        if (mobileToggle) {
            mobileToggle.setAttribute('aria-expanded', 'false');
        }
    }

    if (mobileToggle) {
        mobileToggle.addEventListener('click', function () {
            if (document.body.classList.contains('dms-sidebar-open')) {
                closeMobileSidebar();
            } else {
                openMobileSidebar();
            }
        });
    }

    if (mobileClose) {
        mobileClose.addEventListener('click', closeMobileSidebar);
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeMobileSidebar);
    }

    if (sidebar) {
        sidebar.querySelectorAll('.nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (!desktopQuery.matches) {
                    closeMobileSidebar();
                }
            });
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeMobileSidebar();
        }
    });

    if (desktopQuery.addEventListener) {
        desktopQuery.addEventListener('change', function (event) {
            if (event.matches) {
                closeMobileSidebar();
            }
        });
    }

    // ---------------------------------------------------------------------
    // Shared behaviours.
    // ---------------------------------------------------------------------
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (event) {
            var message = el.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        });
    });

    document.querySelectorAll('form[data-auto-submit] select').forEach(function (select) {
        select.addEventListener('change', function () {
            select.form.submit();
        });
    });

    var itemsBody = document.getElementById('orderItemsBody');
    var addItemButton = document.getElementById('addOrderItem');
    if (itemsBody && addItemButton) {
        var reindex = function () {
            itemsBody.querySelectorAll('tr').forEach(function (row, index) {
                row.querySelectorAll('input, select').forEach(function (input) {
                    input.name = input.name.replace(/items\[\d+]/, 'items[' + index + ']');
                    input.id = input.id.replace(/items-\d+/, 'items-' + index);
                });
            });
        };

        addItemButton.addEventListener('click', function () {
            var template = document.getElementById('orderItemTemplate');
            if (!template) {
                return;
            }
            var index = itemsBody.querySelectorAll('tr').length;
            var html = template.innerHTML.replace(/__INDEX__/g, String(index));
            var wrapper = document.createElement('tbody');
            wrapper.innerHTML = html.trim();
            if (wrapper.firstElementChild) {
                itemsBody.appendChild(wrapper.firstElementChild);
                reindex();
            }
        });

        itemsBody.addEventListener('click', function (event) {
            var button = event.target.closest('.remove-order-item');
            if (!button) {
                return;
            }
            if (itemsBody.querySelectorAll('tr').length <= 1) {
                window.alert('At least one item is required.');
                return;
            }
            button.closest('tr').remove();
            reindex();
        });
    }

    document.querySelectorAll('[data-geolocate]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!navigator.geolocation) {
                window.alert('Geolocation is not supported by this browser.');
                return;
            }
            navigator.geolocation.getCurrentPosition(function (position) {
                var latInput = document.querySelector(button.getAttribute('data-lat-target'));
                var lngInput = document.querySelector(button.getAttribute('data-lng-target'));
                if (latInput) {
                    latInput.value = position.coords.latitude.toFixed(7);
                }
                if (lngInput) {
                    lngInput.value = position.coords.longitude.toFixed(7);
                }
            }, function () {
                window.alert('Unable to read your location.');
            }, { enableHighAccuracy: true, timeout: 10000 });
        });
    });
})();
