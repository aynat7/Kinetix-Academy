/* Minimal auth.js stub to prevent 404s and provide simple client-side handlers
   This is purely a client-side convenience for the static prototype.
*/
(function(){
    'use strict';

    // Simple login handler: store a flag in localStorage and redirect
    function handleLogin(e) {
        e.preventDefault();
        const form = e.currentTarget;
        const email = form.querySelector('input[type="email"]') && form.querySelector('input[type="email"]').value;
        if (email) {
            localStorage.setItem('authUser', email);
            try { window.location.href = 'dashboard.php'; } catch(e){}
        }
    }

    function handleRegister(e) {
        e.preventDefault();
        const form = e.currentTarget;
        const email = form.querySelector('input[type="email"]') && form.querySelector('input[type="email"]').value;
        if (email) {
            localStorage.setItem('authUser', email);
            try { window.location.href = 'dashboard.php'; } catch(e){}
        }
    }

    function attachIfPresent() {
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            // loginForm.addEventListener('submit', handleLogin);
        }

        const registerForm = document.getElementById('registerForm');
        if (registerForm) {
            // registerForm.addEventListener('submit', handleRegister);
        }

        // Simple sign-out links
        document.querySelectorAll('[data-signout]').forEach(el => el.addEventListener('click', function(e){
            e.preventDefault(); localStorage.removeItem('authUser'); window.location.href = 'index.html';
        }));
    }

    document.addEventListener('DOMContentLoaded', attachIfPresent);

    // expose a small API
    window.auth = {
        currentUser: function(){ return localStorage.getItem('authUser'); },
        signOut: function(){ localStorage.removeItem('authUser'); window.location.href='index.html'; }
    };

})();
