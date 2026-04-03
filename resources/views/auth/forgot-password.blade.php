<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mot de passe oublié - ImmoPro</title>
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
            max-width: 450px;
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

        /* Instructions */
        .instructions {
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.05), rgba(37, 99, 235, 0.1));
            border: 1px solid rgba(37, 99, 235, 0.2);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .instructions h3 {
            color: var(--primary-blue);
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .instructions ul {
            list-style: none;
            padding: 0;
        }

        .instructions li {
            color: var(--text-primary);
            font-size: 0.9rem;
            margin-bottom: 8px;
            padding-left: 20px;
            position: relative;
        }

        .instructions li::before {
            content: '✓';
            position: absolute;
            left: 0;
            color: var(--success-green);
            font-weight: bold;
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
            <h1 class="auth-title">Mot de passe oublié</h1>
            <p class="auth-subtitle">
                Entrez votre email et nous vous enverrons un lien pour réinitialiser votre mot de passe
            </p>
        </div>

        <!-- Instructions -->
        <div class="instructions">
            <h3>📧 Instructions</h3>
            <ul>
                <li>Entrez l'adresse email associée à votre compte</li>
                <li>Vous recevrez un email avec un lien de réinitialisation</li>
                <li>Cliquez sur le lien pour définir un nouveau mot de passe</li>
                <li>Le lien expirera après 24 heures</li>
            </ul>
        </div>

        <!-- Success Message -->
        <div class="success-message" id="successMessage">
            ✅ Email de réinitialisation envoyé ! Vérifiez votre boîte de réception.
        </div>

        <!-- Form -->
        <form class="auth-form" id="forgotForm">
            <!-- Email -->
            <div class="form-group">
                <label class="form-label">
                    Email <span class="required">*</span>
                </label>
                <input type="email" class="form-input" id="email" name="email" required autocomplete="email">
                <div class="form-error" id="emailError">Veuillez entrer un email valide</div>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="submit-btn" id="submitBtn">
                Envoyer le lien de réinitialisation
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
        const form = document.getElementById('forgotForm');
        const submitBtn = document.getElementById('submitBtn');
        const successMessage = document.getElementById('successMessage');

        // Real-time validation
        document.getElementById('email').addEventListener('blur', validateEmail);

        function validateEmail() {
            const input = document.getElementById('email');
            const error = document.getElementById('emailError');
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (!emailRegex.test(input.value)) {
                input.classList.add('error');
                error.classList.add('show');
                return false;
            } else {
                input.classList.remove('error');
                error.classList.remove('show');
                return true;
            }
        }

        // Form submission
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Hide success message
            successMessage.classList.remove('show');
            
            // Validate email
            if (!validateEmail()) {
                document.getElementById('emailError').scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            
            // Disable submit button
            submitBtn.disabled = true;
            submitBtn.textContent = 'Envoi en cours...';
            
            // Prepare form data
            const formData = new FormData(form);
            const data = Object.fromEntries(formData);
            
            try {
                // Simulate API call
                const response = await fetch('/api/v1/auth/forgot-password', {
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
                    successMessage.textContent = '✅ ' + (result.message || 'Email de réinitialisation envoyé ! Vérifiez votre boîte de réception.');
                    
                    // Clear form
                    form.reset();
                    
                    // Redirect to login after 5 seconds
                    setTimeout(() => {
                        window.location.href = '/login';
                    }, 5000);
                } else {
                    // Show error
                    alert(result.message || 'Erreur lors de l\'envoi de l\'email de réinitialisation');
                }
            } catch (error) {
                console.error('Forgot password error:', error);
                alert('Erreur de connexion. Veuillez réessayer.');
            } finally {
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.textContent = 'Envoyer le lien de réinitialisation';
            }
        });

        // Auto-focus on email field
        document.getElementById('email').focus();
    </script>
</body>
</html>
