<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil - ImmoPro</title>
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
            background: #f8fafc;
            min-height: 100vh;
            color: var(--text-primary);
        }

        /* Header */
        .header {
            background: white;
            border-bottom: 1px solid var(--border-color);
            padding: 16px 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-orange));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: white;
            font-weight: bold;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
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
            font-size: 24px;
            font-weight: 800;
            color: var(--text-primary);
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .btn-header {
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn-secondary {
            background: var(--bg-gradient);
            color: white;
        }

        .btn-secondary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        /* Profile Layout */
        .profile-layout {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
        }

        /* Profile Sidebar */
        .profile-sidebar {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-color);
            padding: 30px;
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .profile-avatar {
            text-align: center;
            margin-bottom: 30px;
        }

        .avatar-container {
            width: 120px;
            height: 120px;
            margin: 0 auto 20px;
            position: relative;
        }

        .avatar-image {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary-blue);
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-orange));
        }

        .avatar-upload {
            position: absolute;
            bottom: 0;
            right: 0;
            background: var(--accent-orange);
            color: white;
            border: 3px solid white;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .avatar-upload:hover {
            transform: scale(1.1);
            background: #ea580c;
        }

        .profile-name {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .profile-email {
            color: var(--text-secondary);
            font-size: 0.95rem;
            margin-bottom: 20px;
        }

        .profile-role {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 30px;
        }

        .role-client {
            background: linear-gradient(135deg, var(--success-green), #22c55e);
            color: white;
        }

        .role-owner {
            background: linear-gradient(135deg, var(--primary-blue), #3b82f6);
            color: white;
        }

        .role-admin {
            background: linear-gradient(135deg, var(--error-red), #dc2626);
            color: white;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 30px;
        }

        .stat-item {
            text-align: center;
            padding: 16px;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px solid var(--border-color);
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--primary-blue);
            margin-bottom: 4px;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.85rem;
        }

        .profile-menu {
            list-style: none;
        }

        .profile-menu li {
            margin-bottom: 8px;
        }

        .profile-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 10px;
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }

        .profile-menu a:hover {
            background: rgba(37, 99, 235, 0.1);
            color: var(--primary-blue);
        }

        .profile-menu a.active {
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-dark));
            color: white;
        }

        /* Profile Content */
        .profile-content {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .content-header {
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-dark));
            color: white;
            padding: 24px 30px;
        }

        .content-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .content-header p {
            opacity: 0.9;
            font-size: 0.95rem;
        }

        .content-body {
            padding: 40px 30px;
        }

        /* Form Sections */
        .form-section {
            margin-bottom: 40px;
        }

        .form-section:last-child {
            margin-bottom: 0;
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--border-color);
        }

        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 24px;
        }

        .form-grid-2 {
            grid-template-columns: repeat(2, 1fr);
        }

        /* Form Groups */
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.95rem;
        }

        .form-label .required {
            color: var(--error-red);
            margin-left: 2px;
        }

        .form-input,
        .form-select,
        .form-textarea {
            padding: 12px 16px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
            background: white;
            font-family: inherit;
        }

        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .form-textarea {
            resize: vertical;
            min-height: 100px;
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

        /* Form Actions */
        .form-actions {
            display: flex;
            gap: 16px;
            justify-content: flex-end;
            padding-top: 30px;
            border-top: 1px solid var(--border-color);
        }

        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-dark));
            color: white;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37, 99, 235, 0.4);
        }

        .btn-secondary {
            background: #f8fafc;
            color: var(--text-primary);
            border: 2px solid var(--border-color);
        }

        .btn-secondary:hover {
            background: var(--border-color);
        }

        /* Success Message */
        .success-message {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.2));
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: var(--success-green);
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: none;
            align-items: center;
            gap: 12px;
        }

        .success-message.show {
            display: flex;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .profile-layout {
                grid-template-columns: 1fr;
            }

            .profile-sidebar {
                position: static;
            }

            .form-grid-2 {
                grid-template-columns: 1fr;
            }

            .content-body {
                padding: 30px 20px;
            }

            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo-container">
                <div class="logo-icon"></div>
                <div class="logo-text">ImmoPro</div>
            </div>
            
            <div class="header-actions">
                <a href="/dashboard" class="btn-header btn-secondary">
                    ← Retour au tableau de bord
                </a>
            </div>
        </div>
    </header>

    <!-- Container -->
    <div class="container">
        <div class="profile-layout">
            <!-- Profile Sidebar -->
            <aside class="profile-sidebar">
                <div class="profile-avatar">
                    <div class="avatar-container">
                        <div class="avatar-image"></div>
                        <div class="avatar-upload">📷</div>
                    </div>
                    <div class="profile-name">Jean Dupont</div>
                    <div class="profile-email">jean.dupont@example.com</div>
                    <div class="profile-role role-owner">Propriétaire</div>
                </div>

                <div class="profile-stats">
                    <div class="stat-item">
                        <div class="stat-number">12</div>
                        <div class="stat-label">Propriétés</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">48</div>
                        <div class="stat-label">Locations</div>
                    </div>
                </div>

                <ul class="profile-menu">
                    <li>
                        <a href="/profile" class="active">
                            👤 Mon profil
                        </a>
                    </li>
                    <li>
                        <a href="/profile/security">
                            🔐 Sécurité
                        </a>
                    </li>
                    <li>
                        <a href="/profile/notifications">
                            🔔 Notifications
                        </a>
                    </li>
                    <li>
                        <a href="/profile/subscription">
                            💳 Abonnement
                        </a>
                    </li>
                    <li>
                        <a href="/profile/settings">
                            ⚙️ Paramètres
                        </a>
                    </li>
                </ul>
            </aside>

            <!-- Profile Content -->
            <main class="profile-content">
                <div class="content-header">
                    <h2>Informations personnelles</h2>
                    <p>Mettez à jour vos informations personnelles et vos préférences</p>
                </div>

                <div class="content-body">
                    <!-- Success Message -->
                    <div class="success-message" id="successMessage">
                        ✅ Profil mis à jour avec succès !
                    </div>

                    <form id="profileForm">
                        <!-- Section 1: Informations de base -->
                        <div class="form-section">
                            <h3 class="section-title">📋 Informations de base</h3>
                            
                            <div class="form-grid form-grid-2">
                                <div class="form-group">
                                    <label class="form-label">
                                        Prénom <span class="required">*</span>
                                    </label>
                                    <input type="text" class="form-input" id="firstName" name="first_name" value="Jean" required>
                                    <div class="form-error" id="firstNameError">Veuillez entrer votre prénom</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">
                                        Nom <span class="required">*</span>
                                    </label>
                                    <input type="text" class="form-input" id="lastName" name="last_name" value="Dupont" required>
                                    <div class="form-error" id="lastNameError">Veuillez entrer votre nom</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">
                                        Email <span class="required">*</span>
                                    </label>
                                    <input type="email" class="form-input" id="email" name="email" value="jean.dupont@example.com" required>
                                    <div class="form-error" id="emailError">Veuillez entrer un email valide</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">
                                        Téléphone <span class="required">*</span>
                                    </label>
                                    <input type="tel" class="form-input" id="phone" name="phone" value="+237 6 123 456 78" required>
                                    <div class="form-error" id="phoneError">Veuillez entrer votre numéro de téléphone</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">
                                        Date de naissance
                                    </label>
                                    <input type="date" class="form-input" id="birthDate" name="birth_date" value="1985-06-15">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">
                                        Genre
                                    </label>
                                    <select class="form-select" id="gender" name="gender">
                                        <option value="">Sélectionner...</option>
                                        <option value="male" selected>Homme</option>
                                        <option value="female">Femme</option>
                                        <option value="other">Autre</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Section 2: Adresse -->
                        <div class="form-section">
                            <h3 class="section-title">📍 Adresse</h3>
                            
                            <div class="form-grid form-grid-2">
                                <div class="form-group">
                                    <label class="form-label">
                                        Adresse
                                    </label>
                                    <input type="text" class="form-input" id="address" name="address" value="123 Rue de la République">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">
                                        Ville <span class="required">*</span>
                                    </label>
                                    <input type="text" class="form-input" id="city" name="city" value="Douala" required>
                                    <div class="form-error" id="cityError">Veuillez entrer votre ville</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">
                                        Région/État <span class="required">*</span>
                                    </label>
                                    <input type="text" class="form-input" id="region" name="region" value="Littoral" required>
                                    <div class="form-error" id="regionError">Veuillez entrer votre région</div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">
                                        Code postal
                                    </label>
                                    <input type="text" class="form-input" id="postalCode" name="postal_code" value="12345">
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Bio -->
                        <div class="form-section">
                            <h3 class="section-title">📝 Bio</h3>
                            
                            <div class="form-group full-width">
                                <label class="form-label">
                                    Biographie
                                </label>
                                <textarea class="form-textarea" id="bio" name="bio" placeholder="Parlez-nous un peu de vous...">Propriétaire expérimenté avec plus de 10 ans dans l'immobilier. Spécialisé dans les appartements et les maisons de luxe dans la région de Douala.</textarea>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" onclick="window.location.reload()">
                                Annuler
                            </button>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                💾 Enregistrer les modifications
                            </button>
                        </div>
                    </form>
                </div>
            </main>
        </div>
    </div>

    <script>
        // Form elements
        const form = document.getElementById('profileForm');
        const submitBtn = document.getElementById('submitBtn');
        const successMessage = document.getElementById('successMessage');

        // Form validation
        function validateForm() {
            let isValid = true;
            
            // Validate required fields
            const requiredFields = ['firstName', 'lastName', 'email', 'phone', 'city', 'region'];
            
            requiredFields.forEach(fieldId => {
                const field = document.getElementById(fieldId);
                const error = document.getElementById(fieldId + 'Error');
                
                if (!field.value.trim()) {
                    field.classList.add('error');
                    error.classList.add('show');
                    isValid = false;
                } else {
                    field.classList.remove('error');
                    error.classList.remove('show');
                }
            });
            
            // Validate email format
            const emailField = document.getElementById('email');
            const emailError = document.getElementById('emailError');
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (!emailRegex.test(emailField.value)) {
                emailField.classList.add('error');
                emailError.classList.add('show');
                emailError.textContent = 'Veuillez entrer un email valide';
                isValid = false;
            }
            
            return isValid;
        }

        // Form submission
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            if (!validateForm()) {
                // Scroll to first error
                const firstError = document.querySelector('.form-error.show');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }
            
            // Disable submit button
            submitBtn.disabled = true;
            submitBtn.textContent = 'Enregistrement en cours...';
            
            // Prepare form data
            const formData = new FormData(form);
            const data = Object.fromEntries(formData);
            
            try {
                // Simulate API call
                const response = await fetch('/api/v1/profile', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'Authorization': 'Bearer ' + localStorage.getItem('auth_token')
                    },
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Show success message
                    successMessage.classList.add('show');
                    
                    // Scroll to top
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    
                    // Hide success message after 5 seconds
                    setTimeout(() => {
                        successMessage.classList.remove('show');
                    }, 5000);
                } else {
                    // Show error
                    alert(result.message || 'Erreur lors de la mise à jour du profil');
                }
            } catch (error) {
                console.error('Profile update error:', error);
                alert('Erreur de connexion. Veuillez réessayer.');
            } finally {
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.textContent = '💾 Enregistrer les modifications';
            }
        });

        // Real-time validation
        document.querySelectorAll('.form-input, .form-select, .form-textarea').forEach(field => {
            field.addEventListener('blur', function() {
                const error = document.getElementById(this.id + 'Error');
                if (error) {
                    if (this.hasAttribute('required') && !this.value.trim()) {
                        this.classList.add('error');
                        error.classList.add('show');
                    } else {
                        this.classList.remove('error');
                        error.classList.remove('show');
                    }
                }
            });
        });

        // Avatar upload
        document.querySelector('.avatar-upload').addEventListener('click', function() {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*';
            input.onchange = function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        document.querySelector('.avatar-image').style.backgroundImage = `url(${e.target.result})`;
                    };
                    reader.readAsDataURL(file);
                }
            };
            input.click();
        });
    </script>
</body>
</html>
