<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Réinitialiser le mot de passe - ImmoPro</title>
    <style>
        :root {
            --primary-blue: #2563eb;
            --primary-dark: #1e40af;
            --accent-orange: #f97316;
            --success-green: #10b981;
            --error-red: #ef4444;
            --text-primary: #1f2937;
            --text-secondary: #6b7280;
            --border-color: #e5e7eb;
            --bg-gradient: linear-gradient(135deg, #1e3a8a 0%, #2563eb 50%, #3b82f6 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: var(--bg-gradient);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Background decoration */
        .bg-decoration {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            overflow: hidden;
            z-index: 0;
        }

        .bg-decoration::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(30px, -30px) rotate(120deg); }
            66% { transform: translate(-20px, 20px) rotate(240deg); }
        }

        /* Container */
        .auth-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            width: 100%;
            max-width: 500px;
            padding: 40px;
            position: relative;
            z-index: 1;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Logo */
        .logo-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .logo-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-orange));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
            font-weight: bold;
            box-shadow: 0 4px 20px rgba(37, 99, 235, 0.3);
            position: relative;
            overflow: hidden;
        }

        .logo-icon::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjQiIGhlaWdodD0iMjQiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHBhdGggZD0iTTEyIDJMMTMuMDkgMy4wOUMxMy42OSAzLjU5IDE0LjI1IDMuNzUgMTQuNzUgNEwxNiA0LjVWMkwxMlYyWk0xMiAyTDEzLjA5IDMuMDlDMTMuNjkgMy41OSAxNC4yNSAzLjc1IDE0Ljc1IDRMMTYgNC41VjJMMTIgMlpNMTIgNkwxMy4wOSA1LjkxQzEzLjY5IDUuNDEgMTQuMjUgNS4yNSAxNC43NSA1LjVMMTYgNlY2SDEyVjZaTTEyIDEwTDEzLjA5IDkuOTFDMTMuNjkgOS40MSAxNC4yNSA5LjI1IDE0Ljc1IDlMMTYgOVY4SDEyVjEwWk0xMiAxNEwxMy4wOSAxMy45QzEzLjY5IDEzLjQgMTQuMjUgMTMuMjUgMTQuNzUgMTNMMTYgMTNWMThIMTJWMTRaTTEyIDIyTDEzLjA5IDIwLjkxQzEzLjY5IDIwLjQxIDE0LjI1IDIwLjI1IDE0Ljc1IDIwTDE2IDIwVjIySDEyVjIyWiIgZmlsbD0id2hpdGUiLz4KPHN2Zz4K') center/cover no-repeat;
            opacity: 0.9;
        }

        .logo-text {
            font-size: 28px;
            font-weight: 800;
            color: var(--text-primary);
        }

        /* Header */
        .auth-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .auth-title {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .auth-subtitle {
            color: var(--text-secondary);
            font-size: 1rem;
            font-weight: 400;
            line-height: 1.5;
        }

        /* Form */
        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.9rem;
        }

        .form-label .required {
            color: var(--error-red);
            margin-left: 2px;
        }

        .form-input {
            padding: 12px 16px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
            background: white;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .form-input.error {
            border-color: var(--error-red);
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
        }

        .form-error {
            color: var(--error-red);
            font-size: 0.85rem;
            margin-top: 4px;
            display: none;
        }

        .form-error.show {
            display: block;
        }

        /* Password strength */
        .password-strength {
            display: flex;
            gap: 4px;
            margin-top: 8px;
        }

        .strength-bar {
            flex: 1;
            height: 4px;
            background: var(--border-color);
            border-radius: 2px;
            transition: all 0.3s;
        }

        .strength-bar.active {
            background: var(--success-green);
        }

        .strength-bar.weak {
            background: var(--error-red);
        }

        .strength-bar.medium {
            background: var(--accent-orange);
        }

        .strength-text {
            font-size: 0.8rem;
            margin-top: 4px;
            color: var(--text-secondary);
        }

        /* Submit button */
        .submit-btn {
            padding: 14px 24px;
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
            margin-top: 10px;
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), transparent);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .submit-btn:hover::before {
            opacity: 1;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37, 99, 235, 0.3);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* Back link */
        .auth-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }

        .auth-footer p {
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .auth-footer a {
            color: var(--primary-blue);
            text-decoration: none;
            font-weight: 600;
        }

        .auth-footer a:hover {
            text-decoration: underline;
        }

        /* Success message */
        .success-message {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.2));
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: var(--success-green);
            padding: 16px;
            border-radius: 12px;
            text-align: center;
            font-weight: 500;
            margin-bottom: 20px;
            display: none;
        }

        .success-message.show {
            display: block;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Token info */
        .token-info {
            background: linear-gradient(135deg, rgba(249, 115, 22, 0.1), rgba(249, 115, 22, 0.2));
            border: 1px solid rgba(249, 115, 22, 0.3);
            color: var(--accent-orange);
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            text-align: center;
        }

        /* Responsive */
        @media (max-width: 640px) {
            .auth-container {
                padding: 30px 20px;
            }

            .auth-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="bg-decoration"></div>
    
    <div class="auth-container">
        <!-- Logo -->
        <div class="logo-container">
            <div class="logo-icon"></div>
            <div class="logo-text">ImmoPro</div>
        </div>

        <!-- Header -->
        <div class="auth-header">
            <h1 class="auth-title">Réinitialiser le mot de passe</h1>
            <p class="auth-subtitle">
                Choisissez votre nouveau mot de passe
            </p>
        </div>

        <!-- Token Info -->
        <div class="token-info" id="tokenInfo">
            🔑 Token de réinitialisation valide
        </div>

        <!-- Success Message -->
        <div class="success-message" id="successMessage">
            ✅ Mot de passe réinitialisé avec succès ! Redirection vers la connexion...
        </div>

        <!-- Form -->
        <form class="auth-form" id="resetForm">
            <!-- Email (readonly) -->
            <div class="form-group">
                <label class="form-label">
                    Email
                </label>
                <input type="email" class="form-input" id="email" name="email" readonly>
            </div>

            <!-- New Password -->
            <div class="form-group">
                <label class="form-label">
                    Nouveau mot de passe <span class="required">*</span>
                </label>
                <input type="password" class="form-input" id="password" name="password" required>
                <div class="form-error" id="passwordError">Le mot de passe doit contenir au moins 8 caractères</div>
                
                <!-- Password Strength -->
                <div class="password-strength" id="passwordStrength">
                    <div class="strength-bar" data-strength="1"></div>
                    <div class="strength-bar" data-strength="2"></div>
                    <div class="strength-bar" data-strength="3"></div>
                    <div class="strength-bar" data-strength="4"></div>
                </div>
                <div class="strength-text" id="strengthText">Force du mot de passe</div>
            </div>

            <!-- Confirm Password -->
            <div class="form-group">
                <label class="form-label">
                    Confirmer le mot de passe <span class="required">*</span>
                </label>
                <input type="password" class="form-input" id="confirmPassword" name="password_confirmation" required>
                <div class="form-error" id="confirmPasswordError">Les mots de passe ne correspondent pas</div>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="submit-btn" id="submitBtn">
                Réinitialiser le mot de passe
            </button>
        </form>

        <!-- Back link -->
        <div class="auth-footer">
            <p>
                <a href="/login">← Retour à la connexion</a>
            </p>
        </div>
    </div>

    <script>
        // Form elements
        const form = document.getElementById('resetForm');
        const submitBtn = document.getElementById('submitBtn');
        const successMessage = document.getElementById('successMessage');
        const tokenInfo = document.getElementById('tokenInfo');

        // Get token from URL
        const urlParams = new URLSearchParams(window.location.search);
        const token = urlParams.get('token');
        const email = urlParams.get('email');

        // Check if token is present
        if (!token) {
            tokenInfo.textContent = '❌ Token de réinitialisation manquant';
            tokenInfo.style.background = 'linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(239, 68, 68, 0.2))';
            tokenInfo.style.borderColor = 'rgba(239, 68, 68, 0.3)';
            tokenInfo.style.color = 'var(--error-red)';
            submitBtn.disabled = true;
        } else {
            // Set email if provided
            if (email) {
                document.getElementById('email').value = email;
            }
        }

        // Real-time validation
        document.getElementById('password').addEventListener('input', validatePassword);
        document.getElementById('confirmPassword').addEventListener('blur', validateConfirmPassword);

        function validatePassword() {
            const input = document.getElementById('password');
            const error = document.getElementById('passwordError');
            const password = input.value;
            
            if (password.length < 8) {
                input.classList.add('error');
                error.classList.add('show');
                updatePasswordStrength(0);
                return false;
            } else {
                input.classList.remove('error');
                error.classList.remove('show');
                updatePasswordStrength(calculateStrength(password));
                return true;
            }
        }

        function calculateStrength(password) {
            let strength = 0;
            
            // Length
            if (password.length >= 8) strength++;
            if (password.length >= 12) strength++;
            
            // Complexity
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
            if (/\d/.test(password)) strength++;
            if (/[^a-zA-Z\d]/.test(password)) strength++;
            
            return Math.min(strength, 4);
        }

        function updatePasswordStrength(strength) {
            const bars = document.querySelectorAll('.strength-bar');
            const text = document.getElementById('strengthText');
            
            bars.forEach((bar, index) => {
                bar.classList.remove('active', 'weak', 'medium');
                if (index < strength) {
                    bar.classList.add('active');
                    if (strength <= 1) bar.classList.add('weak');
                    else if (strength <= 2) bar.classList.add('medium');
                }
            });
            
            const strengthTexts = ['', 'Faible', 'Moyen', 'Fort', 'Très fort'];
            text.textContent = strengthTexts[strength] || 'Force du mot de passe';
            text.style.color = strength <= 1 ? 'var(--error-red)' : 
                            strength <= 2 ? 'var(--accent-orange)' : 
                            'var(--success-green)';
        }

        function validateConfirmPassword() {
            const password = document.getElementById('password').value;
            const confirmInput = document.getElementById('confirmPassword');
            const error = document.getElementById('confirmPasswordError');
            
            if (confirmInput.value !== password) {
                confirmInput.classList.add('error');
                error.classList.add('show');
                return false;
            } else {
                confirmInput.classList.remove('error');
                error.classList.remove('show');
                return true;
            }
        }

        // Form submission
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Hide success message
            successMessage.classList.remove('show');
            
            // Validate fields
            const isValid = validatePassword() && validateConfirmPassword();
            
            if (!isValid) {
                // Scroll to first error
                const firstError = document.querySelector('.form-error.show');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }
            
            // Disable submit button
            submitBtn.disabled = true;
            submitBtn.textContent = 'Réinitialisation en cours...';
            
            // Prepare form data
            const formData = new FormData(form);
            const data = Object.fromEntries(formData);
            data.token = token;
            
            try {
                // Simulate API call
                const response = await fetch('/api/v1/auth/reset-password', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Show success message
                    successMessage.classList.add('show');
                    successMessage.textContent = '✅ ' + (result.message || 'Mot de passe réinitialisé avec succès ! Redirection vers la connexion...');
                    
                    // Clear form
                    form.reset();
                    updatePasswordStrength(0);
                    
                    // Redirect to login after 2 seconds
                    setTimeout(() => {
                        window.location.href = '/login';
                    }, 2000);
                } else {
                    // Show error
                    alert(result.message || 'Erreur lors de la réinitialisation du mot de passe');
                }
            } catch (error) {
                console.error('Reset password error:', error);
                alert('Erreur de connexion. Veuillez réessayer.');
            } finally {
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.textContent = 'Réinitialiser le mot de passe';
            }
        });

        // Auto-focus on password field
        if (token) {
            document.getElementById('password').focus();
        }
    </script>
</body>
</html>
