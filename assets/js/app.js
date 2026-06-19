// Active nav link highlighting
document.addEventListener('DOMContentLoaded', function() {
    var path = window.location.pathname;
    document.querySelectorAll('.nav-link').forEach(function(link) {
        var href = link.getAttribute('href') || '';
        var linkPath;
        try { linkPath = new URL(href).pathname; } catch (e) { return; }

        var isRoot = linkPath === '/' || linkPath === '';
        var active = isRoot
            ? (path === '/' || path === '/index.php')
            : (path === linkPath || path.startsWith(linkPath.replace(/\/$/, '') + '/'));

        if (active) link.classList.add('nav-active');
    });
});
