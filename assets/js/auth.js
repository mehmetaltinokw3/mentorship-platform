/*
============================================
Dosya: auth.js
Konum: /assets/js/auth.js
Açıklama: Professional Authentication JavaScript
============================================
*/

/**
 * Kadim Mentörlük - Professional Auth System
 * Secure login with comprehensive validation
 */
class AuthManager {
    
    constructor() {
        this.form = document.getElementById('loginForm');
        this.emailInput = document.getElementById('email');
        this.passwordInput = document.getElementById('password');
        this.loginBtn = document.getElementById('loginBtn');
        this.loginBtnText = document.getElementById('loginBtnText');
        this.loginSpinner = document.getElementById('loginSpinner');
        this.alertContainer = document.getElementById('alert-container');
        
        this.maxRetries = 3;
        this.retryDelay = 1000;
        
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.setupPasswordToggle();
        this.setupDemoButtons();
        this.focusFirstInput();
        
        // Check for remember me login
        this.checkRememberLogin();
    }
    
    bindEvents() {
        // Form submission
        this.form.addEventListener('submit', this.handleSubmit.bind(this));
        
        // Real-time validation
        this.emailInput.addEventListener('blur', this.validateEmail.bind(this));
        this.passwordInput.addEventListener('input', this.validatePassword.bind(this));
        
        // Clear alerts on input
        [this.emailInput, this.passwordInput].forEach(input => {
            input.addEventListener('input', () => this.clearAlerts());
        });
        
        // Prevent multiple submissions
        this.form.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.type !== 'submit') {
                e.preventDefault();
                this.form.dispatchEvent(new Event('submit', {bubbles: true}));
            }
        });
    }
    
    setupPasswordToggle() {
        const toggleButton = document.querySelector('.toggle-password');
        const toggleIcon = document.getElementById('password-toggle-icon');
        
        if (toggleButton && toggleIcon) {
            toggleButton.addEventListener('click', () => {
                const isPassword = this.passwordInput.type === 'password';
                
                this.passwordInput.type = isPassword ? 'text' : 'password';
                toggleIcon.className = isPassword ? 'fas fa-eye-slash' : 'fas fa-eye';
            });
        }
    }
    
    setupDemoButtons() {
        const demoButtons = document.querySelectorAll('.demo-fill');
        
        demoButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                const email = e.target.getAttribute('data-email');
                this.fillDemoCredentials(email, '123456');
            });
        });
    }
    
    fillDemoCredentials(email, password) {
        this.emailInput.value = email;
        this.passwordInput.value = password;
        
        // Clear any existing validation errors
        this.clearFieldErrors();
        this.clearAlerts();
        
        // Focus submit button
        this.loginBtn.focus();
    }
    
    async handleSubmit(e) {
        e.preventDefault();
        
        if (this.loginBtn.disabled) return;
        
        // Validate form
        if (!this.validateForm()) {
            this.focusFirstError();
            return;
        }
        
        // Set loading state
        this.setLoadingState(true);
        this.clearAlerts();
        
        try {
            const result = await this.attemptLogin();
            
            if (result.success) {
                this.handleLoginSuccess(result);
            } else {
                this.handleLoginError(result);
            }
            
        } catch (error) {
            console.error('Login error:', error);
            this.handleNetworkError(error);
        }
    }
    
    async attemptLogin(retryCount = 0) {
        try {
            // Update CSRF token if needed
            await this.updateCSRFToken();
            
            const formData = new FormData(this.form);
            
            const response = await fetch(baseURL + 'auth/do_login', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfHash
                },
                credentials: 'same-origin'
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const result = await response.json();
            return { success: result.status === 'success', ...result };
            
        } catch (error) {
            if (retryCount < this.maxRetries) {
                await this.delay(this.retryDelay * (retryCount + 1));
                return this.attemptLogin(retryCount + 1);
            }
            throw error;
        }
    }
    
    handleLoginSuccess(result) {
        this.showAlert(result.message, 'success');
        
        // Disable form to prevent double submission
        this.form.style.pointerEvents = 'none';
        
        // Redirect after delay
        setTimeout(() => {
            if (result.redirect) {
                window.location.href = result.redirect;
            } else {
                window.location.reload();
            }
        }, 1500);
    }
    
    handleLoginError(result) {
        this.showAlert(result.message, 'danger');
        this.setLoadingState(false);
        
        // Focus email field for retry
        this.emailInput.focus();
        
        // Shake animation for visual feedback
        this.form.classList.add('shake-animation');
        setTimeout(() => {
            this.form.classList.remove('shake-animation');
        }, 500);
    }
    
    handleNetworkError(error) {
        let message = 'Bağlantı hatası. Lütfen internet bağlantınızı kontrol edin.';
        
        if (error.message.includes('500')) {
            message = 'Sunucu hatası. Lütfen daha sonra tekrar deneyin.';
        } else if (error.message.includes('timeout')) {
            message = 'İstek zaman aşımına uğradı. Tekrar deneyin.';
        }
        
        this.showAlert(message, 'danger');
        this.setLoadingState(false);
    }
    
    validateForm() {
        let isValid = true;
        
        // Email validation
        if (!this.validateEmail()) {
            isValid = false;
        }
        
        // Password validation
        if (!this.validatePassword()) {
            isValid = false;
        }
        
        return isValid;
    }
    
    validateEmail() {
        const email = this.emailInput.value.trim();
        
        if (!email) {
            this.showFieldError('email', 'Email adresi gereklidir');
            return false;
        }
        
        if (!this.isValidEmail(email)) {
            this.showFieldError('email', 'Geçerli bir email adresi girin');
            return false;
        }
        
        if (email.length > 150) {
            this.showFieldError('email', 'Email adresi çok uzun');
            return false;
        }
        
        this.clearFieldError('email');
        return true;
    }
    
    validatePassword() {
        const password = this.passwordInput.value;
        
        if (!password) {
            this.showFieldError('password', 'Şifre gereklidir');
            return false;
        }
        
        if (password.length < 6) {
            this.showFieldError('password', 'Şifre en az 6 karakter olmalıdır');
            return false;
        }
        
        if (password.length > 255) {
            this.showFieldError('password', 'Şifre çok uzun');
            return false;
        }
        
        this.clearFieldError('password');
        return true;
    }
    
    isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    showFieldError(fieldName, message) {
        const input = document.getElementById(fieldName);
        const errorDiv = document.getElementById(fieldName + '-error');
        
        input.classList.add('is-invalid');
        if (errorDiv) {
            errorDiv.textContent = message;
        }
    }
    
    clearFieldError(fieldName) {
        const input = document.getElementById(fieldName);
        const errorDiv = document.getElementById(fieldName + '-error');
        
        input.classList.remove('is-invalid');
        if (errorDiv) {
            errorDiv.textContent = '';
        }
    }
    
    clearFieldErrors() {
        ['email', 'password'].forEach(field => {
            this.clearFieldError(field);
        });
    }
    
    showAlert(message, type = 'danger') {
        const alertHTML = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                <i class="fas fa-${this.getAlertIcon(type)} mr-2"></i>
                ${message}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        `;
        
        this.alertContainer.innerHTML = alertHTML;
        
        // Auto dismiss success alerts
        if (type === 'success') {
            setTimeout(() => {
                const alert = this.alertContainer.querySelector('.alert');
                if (alert) {
                    $(alert).alert('close');
                }
            }, 5000);
        }
        
        // Scroll to alert
        this.alertContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    
    getAlertIcon(type) {
        const icons = {
            'success': 'check-circle',
            'danger': 'exclamation-triangle',
            'warning': 'exclamation-circle',
            'info': 'info-circle'
        };
        return icons[type] || 'info-circle';
    }
    
    clearAlerts() {
        this.alertContainer.innerHTML = '';
    }
    
    setLoadingState(loading) {
        if (loading) {
            this.loginBtn.disabled = true;
            this.loginBtnText.classList.add('d-none');
            this.loginSpinner.classList.remove('d-none');
            this.form.classList.add('loading');
        } else {
            this.loginBtn.disabled = false;
            this.loginBtnText.classList.remove('d-none');
            this.loginSpinner.classList.add('d-none');
            this.form.classList.remove('loading');
        }
    }
    
    focusFirstInput() {
        if (this.emailInput && !this.emailInput.value) {
            this.emailInput.focus();
        }
    }
    
    focusFirstError() {
        const firstError = this.form.querySelector('.is-invalid');
        if (firstError) {
            firstError.focus();
        }
    }
    
    async updateCSRFToken() {
        try {
            const response = await fetch(baseURL + 'auth/get_csrf_token', {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (response.ok) {
                const data = await response.json();
                if (data.csrf_token) {
                    const csrfInput = this.form.querySelector(`input[name="${csrfTokenName}"]`);
                    if (csrfInput) {
                        csrfInput.value = data.csrf_token;
                    }
                }
            }
        } catch (error) {
            console.warn('CSRF token update failed:', error);
        }
    }
    
    checkRememberLogin() {
        // Check if user has remember token
        const hasRememberToken = document.cookie.includes('remember_token=');
        
        if (hasRememberToken && !this.isLoggedIn()) {
            // Attempt automatic login
            this.attemptRememberLogin();
        }
    }
    
    async attemptRememberLogin() {
        try {
            const response = await fetch(baseURL + 'auth/remember_login', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });
            
            if (response.ok) {
                const result = await response.json();
                if (result.success) {
                    window.location.href = result.redirect;
                }
            }
        } catch (error) {
            console.warn('Remember login failed:', error);
        }
    }
    
    isLoggedIn() {
        // Simple check - in real app this would be more sophisticated
        return window.location.pathname.includes('dashboard');
    }
    
    delay(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }
}

/**
 * Additional Security Features
 */
class SecurityManager {
    
    static init() {
        this.preventBruteForce();
        this.detectSuspiciousActivity();
        this.setupCSPReporting();
    }
    
    static preventBruteForce() {
        let attemptCount = parseInt(localStorage.getItem('login_attempts') || '0');
        let lastAttempt = parseInt(localStorage.getItem('last_attempt') || '0');
        
        // Reset counter after 30 minutes
        if (Date.now() - lastAttempt > 30 * 60 * 1000) {
            attemptCount = 0;
            localStorage.removeItem('login_attempts');
            localStorage.removeItem('last_attempt');
        }
        
        // Block if too many attempts
        if (attemptCount >= 10) {
            const timeLeft = Math.ceil((30 * 60 * 1000 - (Date.now() - lastAttempt)) / 60000);
            alert(`Too many failed attempts. Please wait ${timeLeft} minutes.`);
            window.location.href = baseURL;
        }
    }
    
    static recordFailedAttempt() {
        let attemptCount = parseInt(localStorage.getItem('login_attempts') || '0');
        localStorage.setItem('login_attempts', (attemptCount + 1).toString());
        localStorage.setItem('last_attempt', Date.now().toString());
    }
    
    static clearFailedAttempts() {
        localStorage.removeItem('login_attempts');
        localStorage.removeItem('last_attempt');
    }
    
    static detectSuspiciousActivity() {
        // Monitor for automated behavior
        let rapidClicks = 0;
        let lastClickTime = 0;
        
        document.addEventListener('click', () => {
            const now = Date.now();
            if (now - lastClickTime < 100) { // Less than 100ms between clicks
                rapidClicks++;
                if (rapidClicks > 5) {
                    console.warn('Suspicious rapid clicking detected');
                    // Could implement CAPTCHA here
                }
            } else {
                rapidClicks = 0;
            }
            lastClickTime = now;
        });
    }
    
    static setupCSPReporting() {
        // Listen for CSP violations
        document.addEventListener('securitypolicyviolation', (e) => {
            console.warn('CSP Violation:', e.violatedDirective, e.blockedURI);
            
            // Report to server (optional)
            fetch(baseURL + 'security/csp-report', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    directive: e.violatedDirective,
                    blocked_uri: e.blockedURI,
                    line_number: e.lineNumber,
                    source_file: e.sourceFile
                })
            }).catch(() => {}); // Ignore reporting errors
        });
    }
}

/**
 * Accessibility Enhancements
 */
class AccessibilityManager {
    
    static init() {
        this.setupKeyboardNavigation();
        this.setupScreenReaderSupport();
        this.setupFocusManagement();
    }
    
    static setupKeyboardNavigation() {
        // Enhanced keyboard navigation
        document.addEventListener('keydown', (e) => {
            // Alt + L to focus login form
            if (e.altKey && e.key === 'l') {
                e.preventDefault();
                document.getElementById('email')?.focus();
            }
            
            // Escape to clear alerts
            if (e.key === 'Escape') {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    $(alert).alert('close');
                });
            }
        });
    }
    
    static setupScreenReaderSupport() {
        // Add screen reader announcements
        const announceToScreenReader = (message) => {
            const announcement = document.createElement('div');
            announcement.setAttribute('aria-live', 'polite');
            announcement.setAttribute('aria-atomic', 'true');
            announcement.className = 'sr-only';
            announcement.textContent = message;
            
            document.body.appendChild(announcement);
            
            setTimeout(() => {
                document.body.removeChild(announcement);
            }, 1000);
        };
        
        // Announce login attempts
        window.announceToScreenReader = announceToScreenReader;
    }
    
    static setupFocusManagement() {
        // Focus management for better UX
        let lastFocusedElement = null;
        
        document.addEventListener('focusin', (e) => {
            lastFocusedElement = e.target;
        });
        
        // Return focus after modal closes
        $(document).on('hidden.bs.modal', () => {
            if (lastFocusedElement) {
                lastFocusedElement.focus();
            }
        });
    }
}

/**
 * Initialize Everything
 */
document.addEventListener('DOMContentLoaded', () => {
    // Initialize main auth system
    window.authManager = new AuthManager();
    
    // Initialize security features
    SecurityManager.init();
    
    // Initialize accessibility features
    AccessibilityManager.init();
    
    // Performance monitoring
    if ('performance' in window) {
        window.addEventListener('load', () => {
            const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
            console.log(`Page load time: ${loadTime}ms`);
        });
    }
    
    // Console warning for security
    if (typeof console !== 'undefined') {
        console.log('%cDUR!', 'color: red; font-size: 50px; font-weight: bold;');
        console.log('%cBu bir tarayıcı özelliğidir ve geliştiriciler için tasarlanmıştır. Birisi size buraya kod kopyalayıp yapıştırmanızı söylediyse, bu bir dolandırıcılık girişimidir.', 'color: red; font-size: 16px;');
    }
});

// Export for global access if needed
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { AuthManager, SecurityManager, AccessibilityManager };
}