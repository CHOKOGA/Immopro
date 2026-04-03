<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription - ImmoPro</title>
    <style>
        :root {
            --primary-blue: #185FA5;
            --primary-dark: #042C53;
            --accent-orange: #E24B4A;
            --accent-yellow: #F59E0B;
            --accent-green: #1D9E75;
            --accent-purple: #534AB7;
            --success-green: #1D9E75;
            --error-red: #A32D2D;
            --text-primary: #1F2937;
            --text-secondary: #6B7280;
            --border-color: #E5E7EB;
            --bg-gradient: linear-gradient(135deg, #185FA5 0%, #1E40AF 50%, #2563EB 100%);
            --card-gradient: linear-gradient(135deg, #185FA5 0%, #1E40AF 50%, #2563EB 100%);
            --button-gradient: linear-gradient(135deg, #185FA5 0%, #1E40AF 50%, #2563EB 100%);
            --input-gradient: linear-gradient(135deg, #F8FAFC 0%, #F1F5F9 100%);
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

        .bg-decoration::after {
            content: '';
            position: absolute;
            bottom: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(249, 115, 22, 0.1) 0%, transparent 70%);
            animation: float 15s ease-in-out infinite reverse;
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
            background: var(--card-gradient);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
            font-weight: bold;
            box-shadow: 0 4px 20px rgba(30, 58, 138, 0.3);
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
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .auth-subtitle {
            color: var(--text-secondary);
            font-size: 1rem;
            font-weight: 400;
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

        /* Role Selection */
        .role-selection {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 10px;
        }

        .role-card {
            position: relative;
            cursor: pointer;
            transition: all 0.3s;
        }

        .role-input {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .role-label {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 16px 12px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
            background: white;
        }

        .role-icon {
            font-size: 2rem;
            margin-bottom: 8px;
        }

        .role-name {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.9rem;
            margin-bottom: 4px;
        }

        .role-desc {
            font-size: 0.75rem;
            color: var(--text-secondary);
            line-height: 1.3;
        }

        .role-input:checked + .role-label {
            border-color: var(--accent-orange);
            background: linear-gradient(135deg, rgba(249, 115, 22, 0.05), rgba(249, 115, 22, 0.1));
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
        }

        .role-input:checked + .role-label .role-name {
            color: var(--accent-orange);
        }

        .role-label:hover {
            border-color: var(--primary-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.15);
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
            background: var(--accent-yellow);
        }

        .strength-text {
            font-size: 0.8rem;
            margin-top: 4px;
            color: var(--text-secondary);
        }

        /* Terms */
        .terms-group {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 16px;
            background: linear-gradient(135deg, rgba(37, 99, 235, 0.05), rgba(37, 99, 235, 0.1));
            border-radius: 12px;
            border: 1px solid rgba(37, 99, 235, 0.2);
        }

        .checkbox-input {
            width: 20px;
            height: 20px;
            margin-top: 2px;
            cursor: pointer;
        }

        .terms-label {
            flex: 1;
            font-size: 0.9rem;
            color: var(--text-primary);
            line-height: 1.5;
        }

        .terms-label a {
            color: var(--primary-blue);
            text-decoration: none;
            font-weight: 600;
        }

        .terms-label a:hover {
            text-decoration: underline;
        }

        /* Submit button */
        .submit-btn {
            padding: 14px 24px;
            background: var(--button-gradient);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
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

        /* Login link */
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

        /* Progress Steps */
        .progress-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            position: relative;
        }

        .progress-steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--border-color);
            z-index: 0;
        }

        .progress-line {
            position: absolute;
            top: 20px;
            left: 0;
            height: 2px;
            background: var(--success-green);
            z-index: 1;
            transition: width 0.3s ease;
        }

        .step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            z-index: 2;
            cursor: pointer;
        }

        .step-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: white;
            border: 2px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--text-secondary);
            transition: all 0.3s ease;
        }

        .step.active .step-circle {
            background: var(--primary-blue);
            border-color: var(--primary-blue);
            color: white;
            box-shadow: 0 0 0 4px rgba(24, 95, 165, 0.2);
        }

        .step.completed .step-circle {
            background: var(--success-green);
            border-color: var(--success-green);
            color: white;
        }

        .step-label {
            margin-top: 8px;
            font-size: 0.85rem;
            color: var(--text-secondary);
            font-weight: 500;
            text-align: center;
        }

        .step.active .step-label {
            color: var(--primary-blue);
            font-weight: 600;
        }

        .step.completed .step-label {
            color: var(--success-green);
            font-weight: 600;
        }

        /* Form Steps */
        .form-step {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .form-step.active {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Step Navigation */
        .step-navigation {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            gap: 15px;
        }

        .nav-btn {
            padding: 12px 24px;
            border-radius: 10px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
        }

        .nav-btn.prev {
            background: var(--border-color);
            color: var(--text-secondary);
        }

        .nav-btn.prev:hover {
            background: var(--text-secondary);
            color: white;
        }

        .nav-btn.next {
            background: var(--button-gradient);
            color: white;
        }

        .nav-btn.next:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(24, 95, 165, 0.3);
        }

        .nav-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .nav-btn.submit {
            background: linear-gradient(135deg, var(--success-green) 0%, #16a34a 50%, #15803d 100%);
        }

        .nav-btn.submit:hover {
            box-shadow: 0 6px 20px rgba(29, 158, 117, 0.3);
        }

        /* Role Selection */
        .role-selection {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .role-card {
            padding: 20px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .role-card:hover {
            border-color: var(--primary-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(24, 95, 165, 0.2);
        }

        .role-card.selected {
            border-color: var(--primary-blue);
            background: linear-gradient(135deg, rgba(24, 95, 165, 0.05), rgba(24, 95, 165, 0.1));
            box-shadow: 0 0 0 4px rgba(24, 95, 165, 0.1);
        }

        .role-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .role-title {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .role-description {
            font-size: 0.85rem;
            color: var(--text-secondary);
            line-height: 1.4;
        }

        /* Enhanced form inputs */
        .form-input.success {
            border-color: var(--success-green);
            box-shadow: 0 0 0 3px rgba(29, 158, 117, 0.1);
        }

        .form-input.error {
            border-color: var(--error-red);
            box-shadow: 0 0 0 3px rgba(163, 45, 45, 0.1);
        }

        /* Responsive */
        @media (max-width: 640px) {
            .auth-container {
                padding: 30px 20px;
            }

            .role-selection {
                grid-template-columns: 1fr;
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
            <h1 class="auth-title">Créer votre compte</h1>
            <p class="auth-subtitle">Rejoignez la plateforme immobilière leader</p>
        </div>

        <!-- Success Message -->
        <div class="success-message" id="successMessage">
            ✅ Inscription réussie ! Redirection vers la page de connexion...
        </div>

        <!-- Progress Steps -->
        <div class="progress-steps">
            <div class="progress-line" id="progressLine" style="width: 0%;"></div>
            <div class="step active" id="step1" onclick="goToStep(1)">
                <div class="step-circle">1</div>
                <div class="step-label">Informations</div>
            </div>
            <div class="step" id="step2" onclick="goToStep(2)">
                <div class="step-circle">2</div>
                <div class="step-label">Rôle</div>
            </div>
            <div class="step" id="step3" onclick="goToStep(3)">
                <div class="step-circle">3</div>
                <div class="step-label">Sécurité</div>
            </div>
        </div>

        <!-- Step 1: Basic Information -->
        <div class="form-step active" id="formStep1">
            <div class="form-group">
                <label class="form-label">
                    Prénom <span class="required">*</span>
                </label>
                <div style="position: relative;">
                    <input type="text" class="form-input" id="firstName" name="first_name" required style="padding-right: 40px;">
                    <span id="firstNameSuccessIcon" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: var(--success-green); display: none;">✓</span>
                </div>
                <div class="form-error" id="firstNameError">Veuillez entrer votre prénom</div>
            </div>

            <div class="form-group">
                <label class="form-label">
                    Nom <span class="required">*</span>
                </label>
                <div style="position: relative;">
                    <input type="text" class="form-input" id="lastName" name="last_name" required style="padding-right: 40px;">
                    <span id="lastNameSuccessIcon" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: var(--success-green); display: none;">✓</span>
                </div>
                <div class="form-error" id="lastNameError">Veuillez entrer votre nom</div>
            </div>

            <div class="form-group">
                <label class="form-label">
                    Email <span class="required">*</span>
                </label>
                <div style="position: relative;">
                    <input type="email" class="form-input" id="email" name="email" required autocomplete="email" style="padding-right: 40px;">
                    <span id="emailSuccessIcon" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: var(--success-green); display: none;">✓</span>
                </div>
                <div class="form-error" id="emailError">Veuillez entrer votre email</div>
            </div>

            <div class="form-group">
                <label class="form-label">
                    Téléphone <span class="required">*</span>
                </label>
                <div style="position: relative;">
                    <input type="tel" class="form-input" id="phone" name="phone" required style="padding-right: 40px;">
                    <span id="phoneSuccessIcon" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: var(--success-green); display: none;">✓</span>
                </div>
                <div class="form-error" id="phoneError">Veuillez entrer votre téléphone</div>
            </div>
        </div>

        <!-- Step 2: Role Selection -->
        <div class="form-step" id="formStep2">
            <div class="role-selection">
                <div class="role-card" onclick="selectRole('client')" id="role-client">
                    <div class="role-icon">🏠</div>
                    <div class="role-title">Acheteur</div>
                    <div class="role-description">Je cherche à acheter un bien immobilier</div>
                </div>
                
                <div class="role-card" onclick="selectRole('owner')" id="role-owner">
                    <div class="role-icon">🏡</div>
                    <div class="role-title">Propriétaire</div>
                    <div class="role-description">Je souhaite vendre ou louer mon bien</div>
                </div>
                
                <div class="role-card" onclick="selectRole('legal-advisor')" id="role-legal-advisor">
                    <div class="role-icon">⚖️</div>
                    <div class="role-title">Conseiller Juridique</div>
                    <div class="role-description">Je suis un professionnel du droit immobilier</div>
                </div>
            </div>
        </div>

        <!-- Step 3: Security -->
        <div class="form-step" id="formStep3">
            <div class="form-group">
                <label class="form-label">
                    Mot de passe <span class="required">*</span>
                </label>
                <div style="position: relative;">
                    <input type="password" class="form-input" id="password" name="password" required style="padding-right: 40px;">
                    <span id="passwordSuccessIcon" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: var(--success-green); display: none;">✓</span>
                </div>
                <div class="form-error" id="passwordError">Le mot de passe doit contenir au moins 8 caractères</div>
            </div>

            <div class="form-group">
                <label class="form-label">
                    Confirmer le mot de passe <span class="required">*</span>
                </label>
                <div style="position: relative;">
                    <input type="password" class="form-input" id="confirmPassword" name="password_confirmation" required style="padding-right: 40px;">
                    <span id="confirmPasswordSuccessIcon" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: var(--success-green); display: none;">✓</span>
                </div>
                <div class="form-error" id="confirmPasswordError">Les mots de passe ne correspondent pas</div>
            </div>

            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="terms" name="terms" class="checkbox-input" required>
                    <label for="terms" class="checkbox-label">
                        J'accepte les <a href="/terms" style="color: var(--primary-blue);">conditions d'utilisation</a> et la <a href="/privacy" style="color: var(--primary-blue);">politique de confidentialité</a> <span class="required">*</span>
                    </label>
                </div>
                <div class="form-error" id="termsError">Vous devez accepter les conditions d'utilisation</div>
            </div>
        </div>

        <!-- Step Navigation -->
        <div class="step-navigation">
            <button type="button" class="nav-btn prev" id="prevBtn" onclick="previousStep()" disabled>
                Précédent
            </button>
            <button type="button" class="nav-btn next" id="nextBtn" onclick="nextStep()">
                Suivant
            </button>
        </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label class="form-label">
                        Prénom <span class="required">*</span>
                    </label>
                    <input type="text" class="form-input" id="firstName" name="first_name" required>
                    <div class="form-error" id="firstNameError">Veuillez entrer votre prénom</div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        Nom <span class="required">*</span>
                    </label>
                    <input type="text" class="form-input" id="lastName" name="last_name" required>
                    <div class="form-error" id="lastNameError">Veuillez entrer votre nom</div>
                </div>
            </div>

            <!-- Email -->
            <div class="form-group">
                <label class="form-label">
                    Email <span class="required">*</span>
                </label>
                <input type="email" class="form-input" id="email" name="email" required>
                <div class="form-error" id="emailError">Veuillez entrer un email valide</div>
            </div>

            <!-- Phone -->
            <div class="form-group">
                <label class="form-label">
                    Téléphone <span class="required">*</span>
                </label>
                <input type="tel" class="form-input" id="phone" name="phone" required>
                <div class="form-error" id="phoneError">Veuillez entrer votre numéro de téléphone</div>
            </div>

            <!-- Role Selection -->
            <div class="form-group">
                <label class="form-label">
                    Type de compte <span class="required">*</span>
                </label>
                <div class="role-selection">
                    <div class="role-card">
                        <input type="radio" id="client" name="role" value="client" class="role-input" checked>
                        <label for="client" class="role-label">
                            <div class="role-icon">👤</div>
                            <div class="role-name">Client</div>
                            <div class="role-desc">Rechercher des propriétés</div>
                        </label>
                    </div>
                    
                    <div class="role-card">
                        <input type="radio" id="owner" name="role" value="owner" class="role-input">
                        <label for="owner" class="role-label">
                            <div class="role-icon">🏠</div>
                            <div class="role-name">Propriétaire</div>
                            <div class="role-desc">Mettre en location/vente</div>
                        </label>
                    </div>
                    
                    <div class="role-card">
                        <input type="radio" id="admin" name="role" value="admin" class="role-input">
                        <label for="admin" class="role-label">
                            <div class="role-icon">👑</div>
                            <div class="role-name">Admin</div>
                            <div class="role-desc">Gérer la plateforme</div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Password -->
            <div class="form-group">
                <label class="form-label">
                    Mot de passe <span class="required">*</span>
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

            <!-- Terms -->
            <div class="terms-group">
                <input type="checkbox" id="terms" name="accept_terms" class="checkbox-input" required>
                <label for="terms" class="terms-label">
                    J'accepte les <a href="/terms" target="_blank">conditions d'utilisation</a> et la <a href="/privacy" target="_blank">politique de confidentialité</a> de ImmoPro. Je consens à recevoir des communications marketing.
                </label>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="submit-btn" id="submitBtn">
                Créer mon compte
            </button>
        </form>

        <!-- Footer -->
        <div class="auth-footer">
            <p>
                Vous avez déjà un compte ? 
                <a href="/login">Connectez-vous</a>
            </p>
        </div>
    </div>

    <script>
        // Form state
        let currentStep = 1;
        const totalSteps = 3;
        let selectedRole = '';
        
        // Form elements
        const form = document.getElementById('registerForm');
        const successMessage = document.getElementById('successMessage');
        
        // Step elements
        const formStep1 = document.getElementById('formStep1');
        const formStep2 = document.getElementById('formStep2');
        const formStep3 = document.getElementById('formStep3');
        
        // Navigation elements
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        
        // Progress elements
        const progressLine = document.getElementById('progressLine');
        const step1 = document.getElementById('step1');
        const step2 = document.getElementById('step2');
        const step3 = document.getElementById('step3');

        // Real-time validation
        document.getElementById('firstName').addEventListener('input', validateFirstName);
        document.getElementById('firstName').addEventListener('blur', validateFirstName);
        document.getElementById('lastName').addEventListener('input', validateLastName);
        document.getElementById('lastName').addEventListener('blur', validateLastName);
        document.getElementById('email').addEventListener('input', validateEmail);
        document.getElementById('email').addEventListener('blur', validateEmail);
        document.getElementById('phone').addEventListener('input', validatePhone);
        document.getElementById('phone').addEventListener('blur', validatePhone);
        document.getElementById('password').addEventListener('input', validatePassword);
        document.getElementById('password').addEventListener('blur', validatePassword);
        document.getElementById('confirmPassword').addEventListener('input', validateConfirmPassword);
        document.getElementById('confirmPassword').addEventListener('blur', validateConfirmPassword);
        document.getElementById('terms').addEventListener('change', validateTerms);

        // Validation functions
        function validateFirstName() {
            const input = document.getElementById('firstName');
            const error = document.getElementById('firstNameError');
            const successIcon = document.getElementById('firstNameSuccessIcon');
            
            if (input.value.trim().length < 2) {
                input.classList.remove('success');
                input.classList.add('error');
                error.classList.add('show');
                successIcon.style.display = 'none';
                return false;
            } else {
                input.classList.remove('error');
                input.classList.add('success');
                error.classList.remove('show');
                successIcon.style.display = 'block';
                return true;
            }
        }

        function validateLastName() {
            const input = document.getElementById('lastName');
            const error = document.getElementById('lastNameError');
            const successIcon = document.getElementById('lastNameSuccessIcon');
            
            if (input.value.trim().length < 2) {
                input.classList.remove('success');
                input.classList.add('error');
                error.classList.add('show');
                successIcon.style.display = 'none';
                return false;
            } else {
                input.classList.remove('error');
                input.classList.add('success');
                error.classList.remove('show');
                successIcon.style.display = 'block';
                return true;
            }
        }

        function validateEmail() {
            const input = document.getElementById('email');
            const error = document.getElementById('emailError');
            const successIcon = document.getElementById('emailSuccessIcon');
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (!emailRegex.test(input.value)) {
                input.classList.remove('success');
                input.classList.add('error');
                error.classList.add('show');
                successIcon.style.display = 'none';
                return false;
            } else {
                input.classList.remove('error');
                input.classList.add('success');
                error.classList.remove('show');
                successIcon.style.display = 'block';
                return true;
            }
        }

        function validatePhone() {
            const input = document.getElementById('phone');
            const error = document.getElementById('phoneError');
            const successIcon = document.getElementById('phoneSuccessIcon');
            const phoneRegex = /^[\+]?[(]?[0-9]{1,4}[)]?[-\s\.]?[(]?[0-9]{1,4}[)]?[-\s\.]?[0-9]{1,9}$/;
            
            if (!phoneRegex.test(input.value)) {
                input.classList.remove('success');
                input.classList.add('error');
                error.classList.add('show');
                successIcon.style.display = 'none';
                return false;
            } else {
                input.classList.remove('error');
                input.classList.add('success');
                error.classList.remove('show');
                successIcon.style.display = 'block';
                return true;
            }
        }

        function validatePassword() {
            const input = document.getElementById('password');
            const error = document.getElementById('passwordError');
            const successIcon = document.getElementById('passwordSuccessIcon');
            
            if (input.value.length < 8) {
                input.classList.remove('success');
                input.classList.add('error');
                error.classList.add('show');
                successIcon.style.display = 'none';
                return false;
            } else {
                input.classList.remove('error');
                input.classList.add('success');
                error.classList.remove('show');
                successIcon.style.display = 'block';
                return true;
            }
        }

        function validateConfirmPassword() {
            const password = document.getElementById('password').value;
            const input = document.getElementById('confirmPassword');
            const error = document.getElementById('confirmPasswordError');
            const successIcon = document.getElementById('confirmPasswordSuccessIcon');
            
            if (input.value !== password || input.value.length < 8) {
                input.classList.remove('success');
                input.classList.add('error');
                error.classList.add('show');
                successIcon.style.display = 'none';
                return false;
            } else {
                input.classList.remove('error');
                input.classList.add('success');
                error.classList.remove('show');
                successIcon.style.display = 'block';
                return true;
            }
        }

        function validateTerms() {
            const input = document.getElementById('terms');
            const error = document.getElementById('termsError');
            
            if (!input.checked) {
                error.classList.add('show');
                return false;
            } else {
                error.classList.remove('show');
                return true;
            }
        }

        // Role selection
        function selectRole(role) {
            selectedRole = role;
            
            // Remove previous selection
            document.querySelectorAll('.role-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selection to clicked role
            document.getElementById(`role-${role}`).classList.add('selected');
        }

        // Step navigation
        function goToStep(step) {
            if (step < currentStep) {
                // Can only go back to completed steps
                if (step === 1 || (step === 2 && isStep1Valid())) {
                    showStep(step);
                }
            } else {
                // Can only go forward if current step is valid
                if (step === 2 && isStep1Valid()) {
                    showStep(step);
                } else if (step === 3 && isStep2Valid()) {
                    showStep(step);
                }
            }
        }

        function nextStep() {
            if (currentStep === 1 && isStep1Valid()) {
                showStep(2);
            } else if (currentStep === 2 && isStep2Valid()) {
                showStep(3);
            } else if (currentStep === 3 && isStep3Valid()) {
                submitForm();
            }
        }

        function previousStep() {
            if (currentStep > 1) {
                showStep(currentStep - 1);
            }
        }

        function showStep(step) {
            // Hide all steps
            formStep1.classList.remove('active');
            formStep2.classList.remove('active');
            formStep3.classList.remove('active');
            
            // Show current step
            document.getElementById(`formStep${step}`).classList.add('active');
            
            // Update progress
            updateProgress(step);
            
            // Update navigation buttons
            updateNavigation(step);
            
            currentStep = step;
        }

        function updateProgress(step) {
            const progress = ((step - 1) / (totalSteps - 1)) * 100;
            progressLine.style.width = `${progress}%`;
            
            // Update step indicators
            step1.classList.remove('active', 'completed');
            step2.classList.remove('active', 'completed');
            step3.classList.remove('active', 'completed');
            
            for (let i = 1; i <= step; i++) {
                const stepElement = document.getElementById(`step${i}`);
                if (i < step) {
                    stepElement.classList.add('completed');
                } else if (i === step) {
                    stepElement.classList.add('active');
                }
            }
        }

        function updateNavigation(step) {
            // Update previous button
            if (step === 1) {
                prevBtn.disabled = true;
                prevBtn.textContent = 'Précédent';
            } else {
                prevBtn.disabled = false;
                prevBtn.textContent = 'Précédent';
            }
            
            // Update next button
            if (step === totalSteps) {
                nextBtn.textContent = 'S\'inscrire';
                nextBtn.classList.add('submit');
                nextBtn.onclick = submitForm;
            } else {
                nextBtn.textContent = 'Suivant';
                nextBtn.classList.remove('submit');
                nextBtn.onclick = nextStep;
            }
        }

        function isStep1Valid() {
            return validateFirstName() && validateLastName() && validateEmail() && validatePhone();
        }

        function isStep2Valid() {
            return selectedRole !== '';
        }

        function isStep3Valid() {
            return validatePassword() && validateConfirmPassword() && validateTerms();
        }

        // Form submission
        async function submitForm() {
            if (!isStep3Valid()) {
                // Scroll to first error
                const firstError = document.querySelector('.form-error.show');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }
            
            // Disable submit button
            nextBtn.disabled = true;
            nextBtn.textContent = 'Inscription en cours...';
            
            // Prepare form data
            const formData = {
                first_name: document.getElementById('firstName').value,
                last_name: document.getElementById('lastName').value,
                email: document.getElementById('email').value,
                phone: document.getElementById('phone').value,
                role: selectedRole,
                password: document.getElementById('password').value,
                password_confirmation: document.getElementById('confirmPassword').value,
                terms: document.getElementById('terms').checked
            };
            
            try {
                // Simulate API call
                const response = await fetch('/api/v1/auth/register', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(formData)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Show success message
                    successMessage.classList.add('show');
                    successMessage.textContent = '✅ Inscription réussie ! Redirection vers la page de connexion...';
                    
                    // Redirect after 2 seconds
                    setTimeout(() => {
                        window.location.href = '/login?registered=true';
                    }, 2000);
                } else {
                    // Show error
                    alert('❌ ' + (result.message || 'Une erreur est survenue lors de l\'inscription'));
                }
            } catch (error) {
                console.error('Registration error:', error);
                alert('❌ Erreur d\'inscription. Veuillez réessayer.');
            } finally {
                // Re-enable submit button
                nextBtn.disabled = false;
                nextBtn.textContent = currentStep === totalSteps ? 'S\'inscrire' : 'Suivant';
            }
        }

        // Initialize
        showStep(1);
    </script>
        // Form validation
        const form = document.getElementById('registerForm');
        const submitBtn = document.getElementById('submitBtn');
        const successMessage = document.getElementById('successMessage');

        // Real-time validation
        document.getElementById('firstName').addEventListener('blur', validateFirstName);
        document.getElementById('lastName').addEventListener('blur', validateLastName);
        document.getElementById('email').addEventListener('blur', validateEmail);
        document.getElementById('phone').addEventListener('blur', validatePhone);
        document.getElementById('password').addEventListener('input', validatePassword);
        document.getElementById('confirmPassword').addEventListener('blur', validateConfirmPassword);

        function validateFirstName() {
            const input = document.getElementById('firstName');
            const error = document.getElementById('firstNameError');
            
            if (input.value.trim().length < 2) {
                input.classList.add('error');
                error.classList.add('show');
                return false;
            } else {
                input.classList.remove('error');
                error.classList.remove('show');
                return true;
            }
        }

        function validateLastName() {
            const input = document.getElementById('lastName');
            const error = document.getElementById('lastNameError');
            
            if (input.value.trim().length < 2) {
                input.classList.add('error');
                error.classList.add('show');
                return false;
            } else {
                input.classList.remove('error');
                error.classList.remove('show');
                return true;
            }
        }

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

        function validatePhone() {
            const input = document.getElementById('phone');
            const error = document.getElementById('phoneError');
            const phoneRegex = /^[\d\s\+\-\(\)]+$/;
            
            if (!phoneRegex.test(input.value) || input.value.length < 8) {
                input.classList.add('error');
                error.classList.add('show');
                return false;
            } else {
                input.classList.remove('error');
                error.classList.remove('show');
                return true;
            }
        }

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
                            strength <= 2 ? 'var(--accent-yellow)' : 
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
            
            // Validate all fields
            const isValid = 
                validateFirstName() &&
                validateLastName() &&
                validateEmail() &&
                validatePhone() &&
                validatePassword() &&
                validateConfirmPassword() &&
                document.getElementById('terms').checked;
            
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
            submitBtn.textContent = 'Création en cours...';
            
            // Prepare form data
            const formData = new FormData(form);
            const data = Object.fromEntries(formData);
            
            try {
                // Simulate API call
                const response = await fetch('/api/v1/auth/register', {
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
                    form.reset();
                    updatePasswordStrength(0);
                    
                    // Redirect after 2 seconds
                    setTimeout(() => {
                        window.location.href = '/login';
                    }, 2000);
                } else {
                    // Show error
                    alert(result.message || 'Erreur lors de l\'inscription');
                }
            } catch (error) {
                console.error('Registration error:', error);
                alert('Erreur de connexion. Veuillez réessayer.');
            } finally {
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.textContent = 'Créer mon compte';
            }
        });

        // Role selection animation
        document.querySelectorAll('.role-input').forEach(input => {
            input.addEventListener('change', function() {
                // Add ripple effect
                const label = this.nextElementSibling;
                label.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    label.style.transform = 'scale(1)';
                }, 100);
            });
        });
    </script>
</body>
</html>
