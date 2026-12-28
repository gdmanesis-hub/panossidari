// Cookie banner and Google Analytics (GA4). Nothing is requested from Google before "Accept".
(function () {
    var KEY = 'katerinas_consent_v1';
    var banner = document.getElementById('cookie-consent');
    var id = banner.getAttribute('data-ga');

    function read() {
        try { return localStorage.getItem(KEY); } catch (e) { return null; }
    }
    function write(value) {
        try { value ? localStorage.setItem(KEY, value) : localStorage.removeItem(KEY); } catch (e) {}
    }
    function loadAnalytics() {
        var s = document.createElement('script');
        s.async = true;
        s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
        document.head.appendChild(s);
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () { window.dataLayer.push(arguments); };
        window.gtag('js', new Date());
        window.gtag('config', id);
    }
    // _ga cookies are set on the widest domain the browser allows: expire them on every parent domain
    function deleteAnalyticsCookies() {
        var parts = location.hostname.split('.');
        document.cookie.split(';').forEach(function (c) {
            var name = c.split('=')[0].trim();
            if (name.indexOf('_ga') !== 0) return;
            var end = '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
            document.cookie = name + end;
            for (var i = 0; i < parts.length; i++) {
                document.cookie = name + end + '; domain=' + parts.slice(i).join('.');
            }
        });
    }

    var choice = read();
    if (choice === 'accept') loadAnalytics();
    else {
        deleteAnalyticsCookies(); // left from an earlier "Accept"
        banner.hidden = choice === 'reject';
    }

    banner.addEventListener('click', function (e) {
        var button = e.target.closest('[data-consent]');
        if (!button) return;
        var value = button.getAttribute('data-consent');
        write(value);
        banner.hidden = true;
        if (value === 'accept') loadAnalytics();
        else deleteAnalyticsCookies();
    });
    // Footer link "Cookie Settings": withdraw the choice and ask again (the reload also stops a running gtag.js)
    document.querySelectorAll('[data-consent-reset]').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            write(null);
            deleteAnalyticsCookies();
            location.reload();
        });
    });
})();
