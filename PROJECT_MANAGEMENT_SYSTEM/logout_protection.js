// Logout Protection Script for ProManage
// Prevents browser back button access to authenticated pages after logout

// Set a flag when user is logged in
sessionStorage.setItem('userLoggedIn', 'true');

// Function to check if user session is still valid via AJAX
function checkSessionStatus() {
    return fetch('session_check_ajax.php', {
        method: 'GET',
        credentials: 'same-origin'
    })
    .then(response => response.json())
    .then(data => data.logged_in)
    .catch(() => false);
}

// Handle page show event (when page is loaded from cache or back button)
window.addEventListener('pageshow', function(event) {
    // If page is loaded from cache (back/forward button)
    if (event.persisted) {
        // Check if user is still logged in
        checkSessionStatus().then(isLoggedIn => {
            if (!isLoggedIn) {
                // User is not logged in, redirect to login
                sessionStorage.removeItem('userLoggedIn');
                window.location.replace("LOGIN.php");
            }
        });
    }
});

// Check session status when page loads normally
document.addEventListener('DOMContentLoaded', function() {
    // Only check if this is not the login or signup page
    const currentPage = window.location.pathname;
    if (!currentPage.includes('LOGIN.php') && !currentPage.includes('SIGNUP.php')) {
        checkSessionStatus().then(isLoggedIn => {
            if (!isLoggedIn) {
                // User is not logged in, redirect to login
                sessionStorage.removeItem('userLoggedIn');
                window.location.replace("LOGIN.php");
            }
        });
    }

    // Disable browser cache for authenticated pages
    if (!currentPage.includes('LOGIN.php') && !currentPage.includes('SIGNUP.php')) {
        // Set cache control headers via meta tags (backup to server headers)
        var meta = document.createElement('meta');
        meta.httpEquiv = 'Cache-Control';
        meta.content = 'no-cache, no-store, must-revalidate';
        document.getElementsByTagName('head')[0].appendChild(meta);

        var meta2 = document.createElement('meta');
        meta2.httpEquiv = 'Pragma';
        meta2.content = 'no-cache';
        document.getElementsByTagName('head')[0].appendChild(meta2);

        var meta3 = document.createElement('meta');
        meta3.httpEquiv = 'Expires';
        meta3.content = '0';
        document.getElementsByTagName('head')[0].appendChild(meta3);
    }
});

// Clear the logged in flag when user navigates away (like clicking logout)
window.addEventListener('beforeunload', function() {
    // Only clear if user is going to logout page
    if (document.activeElement && document.activeElement.href && document.activeElement.href.includes('logout.php')) {
        sessionStorage.removeItem('userLoggedIn');
    }
});
