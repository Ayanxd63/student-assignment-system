/**
 * ============================================================
 * script.js — Global JavaScript
 * ============================================================
 * Project : Student Assignment Submission System
 * Team    : M. Ilyas, Ibadullah, Haroon Rashid
 * ============================================================
 *
 * This file contains lightweight, beginner-friendly JavaScript.
 * It runs on every page (loaded via footer.php).
 *
 * TABLE OF CONTENTS:
 *  1. Navbar Scroll Effect
 *  2. Scroll-Triggered Fade-In Animations
 *  3. Auto-Dismiss Flash Alerts
 *  4. Active Nav Link Highlighter
 *  5. Form Input — Show/Hide Password Toggle
 */

// Wait for the HTML page to fully load before running any JS
document.addEventListener('DOMContentLoaded', function () {

    // ─── 1. Navbar Scroll Effect ─────────────────────────────
    // Add a shadow to the navbar when the user scrolls down.
    const navbar = document.querySelector('.navbar');

    if (navbar) {
        window.addEventListener('scroll', function () {
            if (window.scrollY > 20) {
                navbar.classList.add('navbar-scrolled');
            } else {
                navbar.classList.remove('navbar-scrolled');
            }
        });
    }


    // ─── 2. Scroll-Triggered Fade-In Animations ──────────────
    /**
     * IntersectionObserver watches elements as they enter the viewport.
     * When an element with class "fade-in-up" becomes visible,
     * we add the "visible" class which triggers the CSS animation.
     */
    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target); // Stop watching after it's shown once
            }
        });
    }, {
        threshold: 0.1  // Trigger when 10% of the element is visible
    });

    // Observe all elements with the fade-in-up class
    document.querySelectorAll('.fade-in-up').forEach(function (el) {
        observer.observe(el);
    });


    // ─── 3. Auto-Dismiss Flash Alerts ────────────────────────
    /**
     * If a Bootstrap alert has the class "auto-dismiss",
     * it will fade out automatically after 4 seconds.
     * Useful for success / error messages after form submission.
     */
    const autoDismissAlerts = document.querySelectorAll('.alert.auto-dismiss');

    autoDismissAlerts.forEach(function (alert) {
        setTimeout(function () {
            // Use Bootstrap's built-in alert dismiss
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 4000); // 4000 milliseconds = 4 seconds
    });


    // ─── 4. Active Nav Link Highlighter ─────────────────────
    /**
     * Compares each nav link's href to the current page URL.
     * Adds the Bootstrap "active" class to the matching link.
     */
    const currentPath = window.location.pathname;

    document.querySelectorAll('.navbar .nav-link').forEach(function (link) {
        const href = link.getAttribute('href');
        if (href && currentPath.endsWith(href.split('/').pop())) {
            link.classList.add('active');
            link.setAttribute('aria-current', 'page');
        }
    });


    // ─── 5. Show / Hide Password Toggle ─────────────────────
    /**
     * Finds all buttons with data-toggle="password".
     * When clicked, toggles the password input between
     * type="password" (hidden) and type="text" (visible).
     *
     * How to use in HTML:
     *   <input type="password" id="password">
     *   <button data-toggle="password" data-target="#password">Show</button>
     */
    document.querySelectorAll('[data-toggle="password"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-target');
            const input    = document.querySelector(targetId);
            const icon     = btn.querySelector('i');

            if (!input) return;

            if (input.type === 'password') {
                input.type = 'text';
                if (icon) {
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                }
                btn.setAttribute('aria-label', 'Hide password');
            } else {
                input.type = 'password';
                if (icon) {
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
                btn.setAttribute('aria-label', 'Show password');
            }
        });
    });


}); // End DOMContentLoaded
