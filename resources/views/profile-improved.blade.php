@extends('app')

@section('title', 'Mon Profil - ImmoPro')

<div class="profile-container">
    <div class="profile-header">
        <div class="profile-cover">
            <div class="cover-gradient"></div>
            <div class="profile-avatar-section">
                <div class="profile-avatar">
                    {{ strtoupper(substr(auth()->user()->first_name, 0, 1)) }}{{ strtoupper(substr(auth()->user()->last_name, 0, 1)) }}
                </div>
                <button class="avatar-upload" onclick="uploadAvatar()">
                    <span>📷</span>
                </button>
            </div>
            <div class="profile-info">
                <h1 class="profile-name">{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</h1>
                <div class="profile-role">{{ ucfirst(auth()->user()->role) }}</div>
                <div class="profile-meta">
                    <span class="meta-item">
                        <span class="meta-icon">📧</span>
                        {{ auth()->user()->email }}
                    </span>
                    <span class="meta-item">
                        <span class="meta-icon">📅</span>
                        Membre depuis {{ auth()->user()->created_at->format('M Y') }}
                    </span>
                    <span class="meta-item">
                        <span class="meta-icon">✅</span>
                        Profil vérifié
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="profile-content">
        <div class="profile-sidebar">
            <div class="sidebar-menu">
                <a href="#informations" class="menu-item active" onclick="showSection('informations')">
                    <span class="menu-icon">👤</span>
                    Informations personnelles
                </a>
                <a href="#security" class="menu-item" onclick="showSection('security')">
                    <span class="menu-icon">🔐</span>
                    Sécurité
                </a>
                <a href="#preferences" class="menu-item" onclick="showSection('preferences')">
                    <span class="menu-icon">⚙️</span>
                    Préférences
                </a>
                <a href="#notifications" class="menu-item" onclick="showSection('notifications')">
                    <span class="menu-icon">🔔</span>
                    Notifications
                </a>
                @if(auth()->user()->role === 'admin')
                    <a href="#billing" class="menu-item" onclick="showSection('billing')">
                        <span class="menu-icon">💳</span>
                        Facturation
                    </a>
                @endif
            </div>
        </div>

        <div class="profile-main">
            <!-- Informations Personnelles -->
            <div class="section active" id="section-informations">
                <div class="section-header">
                    <h2 class="section-title">Informations personnelles</h2>
                    <p class="section-sub">Gérez vos informations de base</p>
                </div>

                <div class="card">
                    <form class="profile-form" onsubmit="updateProfile(event)">
                        <div class="form-grid">
                            <div class="field">
                                <label class="field-label">Prénom</label>
                                <input type="text" class="input" value="{{ auth()->user()->first_name }}" id="first_name">
                            </div>
                            <div class="field">
                                <label class="field-label">Nom</label>
                                <input type="text" class="input" value="{{ auth()->user()->last_name }}" id="last_name">
                            </div>
                        </div>

                        <div class="field">
                            <label class="field-label">Email professionnel</label>
                            <input type="email" class="input" value="{{ auth()->user()->email }}" id="email">
                        </div>

                        <div class="field">
                            <label class="field-label">Téléphone</label>
                            <input type="tel" class="input" value="{{ auth()->user()->phone ?? '' }}" id="phone" placeholder="+237 6XX XXX XXX">
                        </div>

                        <div class="field">
                            <label class="field-label">Biographie</label>
                            <textarea class="input textarea" id="bio" rows="4" placeholder="Parlez-nous de vous...">{{ auth()->user()->bio ?? '' }}</textarea>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn-primary">Sauvegarder les modifications</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Sécurité -->
            <div class="section" id="section-security">
                <div class="section-header">
                    <h2 class="section-title">Sécurité</h2>
                    <p class="section-sub">Gérez votre mot de passe et l'authentification</p>
                </div>

                <div class="card">
                    <div class="security-item">
                        <div class="security-info">
                            <h3 class="security-title">Mot de passe</h3>
                            <p class="security-desc">Modifiez votre mot de passe régulièrement</p>
                        </div>
                        <button class="btn-secondary" onclick="changePassword()">Changer le mot de passe</button>
                    </div>

                    <div class="security-item">
                        <div class="security-info">
                            <h3 class="security-title">Authentification à deux facteurs</h3>
                            <p class="security-desc">Ajoutez une couche de sécurité supplémentaire</p>
                        </div>
                        <div class="toggle-switch">
                            <input type="checkbox" id="2fa" {{ auth()->user()->two_factor_enabled ? 'checked' : '' }}>
                            <label for="2fa" class="toggle-label">
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>

                    <div class="security-item">
                        <div class="security-info">
                            <h3 class="security-title">Sessions actives</h3>
                            <p class="security-desc">3 appareils connectés</p>
                        </div>
                        <button class="btn-secondary">Gérer les sessions</button>
                    </div>
                </div>
            </div>

            <!-- Préférences -->
            <div class="section" id="section-preferences">
                <div class="section-header">
                    <h2 class="section-title">Préférences</h2>
                    <p class="section-sub">Personnalisez votre expérience</p>
                </div>

                <div class="card">
                    <div class="preference-item">
                        <label class="preference-label">Langue</label>
                        <select class="input" id="language">
                            <option value="fr" {{ auth()->user()->language === 'fr' ? 'selected' : '' }}>Français</option>
                            <option value="en" {{ auth()->user()->language === 'en' ? 'selected' : '' }}>English</option>
                        </select>
                    </div>

                    <div class="preference-item">
                        <label class="preference-label">Fuseau horaire</label>
                        <select class="input" id="timezone">
                            <option value="Africa/Douala">Afrique/Douala (GMT+1)</option>
                            <option value="Africa/Abidjan">Afrique/Abidjan (GMT+0)</option>
                            <option value="Africa/Dakar">Afrique/Dakar (GMT+0)</option>
                        </select>
                    </div>

                    <div class="preference-item">
                        <label class="preference-label">Thème</label>
                        <div class="theme-selector">
                            <label class="theme-option">
                                <input type="radio" name="theme" value="light" {{ auth()->user()->theme === 'light' ? 'checked' : '' }}>
                                <span class="theme-preview">☀️</span>
                                Clair
                            </label>
                            <label class="theme-option">
                                <input type="radio" name="theme" value="dark" {{ auth()->user()->theme === 'dark' ? 'checked' : '' }}>
                                <span class="theme-preview">🌙</span>
                                Sombre
                            </label>
                            <label class="theme-option">
                                <input type="radio" name="theme" value="auto" {{ !auth()->user()->theme || auth()->user()->theme === 'auto' ? 'checked' : '' }}>
                                <span class="theme-preview">🔄</span>
                                Automatique
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notifications -->
            <div class="section" id="section-notifications">
                <div class="section-header">
                    <h2 class="section-title">Notifications</h2>
                    <p class="section-sub">Choisissez les notifications que vous souhaitez recevoir</p>
                </div>

                <div class="card">
                    <div class="notification-group">
                        <h3 class="group-title">Notifications par email</h3>
                        <div class="notification-item">
                            <label class="checkbox-label">
                                <input type="checkbox" class="checkbox" checked>
                                <span class="checkbox-custom"></span>
                                Nouveaux biens correspondant à mes critères
                            </label>
                        </div>
                        <div class="notification-item">
                            <label class="checkbox-label">
                                <input type="checkbox" class="checkbox" checked>
                                <span class="checkbox-custom"></span>
                                Messages des clients
                            </label>
                        </div>
                        <div class="notification-item">
                            <label class="checkbox-label">
                                <input type="checkbox" class="checkbox">
                                <span class="checkbox-custom"></span>
                                Newsletter et promotions
                            </label>
                        </div>
                    </div>

                    <div class="notification-group">
                        <h3 class="group-title">Notifications push</h3>
                        <div class="notification-item">
                            <label class="checkbox-label">
                                <input type="checkbox" class="checkbox" checked>
                                <span class="checkbox-custom"></span>
                                Réservations confirmées
                            </label>
                        </div>
                        <div class="notification-item">
                            <label class="checkbox-label">
                                <input type="checkbox" class="checkbox">
                                <span class="checkbox-custom"></span>
                                Messages instantanés
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.profile-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: 30px;
}

.profile-header {
    grid-column: 1 / -1;
    margin-bottom: 30px;
}

.profile-cover {
    position: relative;
    height: 200px;
    border-radius: 16px;
    overflow: hidden;
    background: linear-gradient(135deg, var(--primary-blue), var(--accent-orange));
}

.cover-gradient {
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(37, 99, 235, 0.8), rgba(249, 115, 22, 0.8));
}

.profile-avatar-section {
    position: absolute;
    bottom: -40px;
    left: 30px;
    display: flex;
    align-items: flex-end;
    gap: 10px;
}

.profile-avatar {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: var(--color-background-primary);
    border: 4px solid white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    font-weight: 600;
    color: var(--primary-blue);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.avatar-upload {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--color-background-primary);
    border: 2px solid white;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
}

.avatar-upload:hover {
    transform: scale(1.1);
}

.profile-info {
    margin-left: 120px;
    padding-top: 20px;
}

.profile-name {
    font-size: 24px;
    font-weight: 600;
    color: white;
    margin-bottom: 4px;
}

.profile-role {
    display: inline-block;
    background: rgba(255, 255, 255, 0.2);
    color: white;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 500;
    margin-bottom: 12px;
}

.profile-meta {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 6px;
    color: rgba(255, 255, 255, 0.9);
    font-size: 14px;
}

.meta-icon {
    font-size: 16px;
}

.profile-sidebar {
    height: fit-content;
}

.sidebar-menu {
    background: var(--color-background-primary);
    border: 1px solid var(--color-border-secondary);
    border-radius: 12px;
    padding: 8px;
}

.menu-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-radius: 8px;
    color: var(--text-secondary);
    text-decoration: none;
    font-weight: 500;
    transition: all 0.15s ease;
    margin-bottom: 4px;
}

.menu-item:hover {
    background: var(--color-background-secondary);
    color: var(--primary-blue);
}

.menu-item.active {
    background: var(--primary-blue);
    color: white;
}

.menu-icon {
    font-size: 18px;
    width: 20px;
    text-align: center;
}

.profile-main {
    background: var(--color-background-primary);
    border: 1px solid var(--color-border-secondary);
    border-radius: 12px;
    padding: 24px;
}

.section {
    display: none;
}

.section.active {
    display: block;
}

.section-header {
    margin-bottom: 24px;
}

.section-title {
    font-size: 20px;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 4px;
}

.section-sub {
    color: var(--text-secondary);
    font-size: 14px;
}

.card {
    background: var(--color-background-primary);
    border: 1px solid var(--color-border-secondary);
    border-radius: 12px;
    padding: 24px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.field {
    margin-bottom: 20px;
}

.field-label {
    display: block;
    font-weight: 500;
    color: var(--text-primary);
    margin-bottom: 6px;
    font-size: 14px;
}

.input {
    width: 100%;
    border: 1px solid var(--color-border-secondary);
    border-radius: 8px;
    padding: 12px 16px;
    font-size: 14px;
    background: var(--color-background-primary);
    color: var(--text-primary);
    transition: all 0.15s ease;
}

.input:focus {
    outline: none;
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

.textarea {
    resize: vertical;
    min-height: 100px;
}

.form-actions {
    display: flex;
    gap: 12px;
    margin-top: 24px;
}

.security-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 0;
    border-bottom: 1px solid var(--color-border-secondary);
}

.security-item:last-child {
    border-bottom: none;
}

.security-info h3 {
    font-size: 16px;
    font-weight: 500;
    color: var(--text-primary);
    margin-bottom: 4px;
}

.security-desc {
    color: var(--text-secondary);
    font-size: 14px;
}

.preference-item {
    margin-bottom: 20px;
}

.preference-label {
    display: block;
    font-weight: 500;
    color: var(--text-primary);
    margin-bottom: 8px;
}

.theme-selector {
    display: flex;
    gap: 12px;
}

.theme-option {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    font-weight: 500;
}

.theme-preview {
    font-size: 20px;
}

.notification-group {
    margin-bottom: 24px;
}

.group-title {
    font-size: 16px;
    font-weight: 500;
    color: var(--text-primary);
    margin-bottom: 16px;
}

.notification-item {
    margin-bottom: 12px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    font-weight: 400;
    color: var(--text-primary);
}

.checkbox {
    display: none;
}

.checkbox-custom {
    width: 16px;
    height: 16px;
    border: 1px solid var(--color-border-secondary);
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s ease;
}

.checkbox:checked + .checkbox-custom {
    background: var(--primary-blue);
    border-color: var(--primary-blue);
    color: white;
}

.checkbox:checked + .checkbox-custom::after {
    content: '✓';
    font-size: 10px;
}

.toggle-switch {
    position: relative;
    width: 48px;
    height: 24px;
}

.toggle-switch input {
    display: none;
}

.toggle-label {
    display: block;
    width: 100%;
    height: 100%;
    background: var(--color-border-secondary);
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.15s ease;
}

.toggle-slider {
    position: absolute;
    top: 2px;
    left: 2px;
    width: 20px;
    height: 20px;
    background: white;
    border-radius: 50%;
    transition: all 0.15s ease;
}

.toggle-switch input:checked + .toggle-label {
    background: var(--primary-blue);
}

.toggle-switch input:checked + .toggle-label .toggle-slider {
    transform: translateX(24px);
}

@media (max-width: 768px) {
    .profile-container {
        grid-template-columns: 1fr;
        padding: 16px;
    }
    
    .profile-info {
        margin-left: 0;
        margin-top: 60px;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .security-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    
    .theme-selector {
        flex-direction: column;
    }
}
</style>

<script>
function showSection(section) {
    // Hide all sections
    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.menu-item').forEach(m => m.classList.remove('active'));
    
    // Show selected section
    document.getElementById('section-' + section).classList.add('active');
    event.target.classList.add('active');
}

function updateProfile(event) {
    event.preventDefault();
    
    const button = event.target.querySelector('button[type="submit"]');
    button.textContent = 'Sauvegarde en cours...';
    button.disabled = true;
    
    setTimeout(() => {
        button.textContent = '✓ Sauvegardé';
        button.style.background = 'var(--success-green)';
        
        setTimeout(() => {
            button.textContent = 'Sauvegarder les modifications';
            button.style.background = '';
            button.disabled = false;
        }, 2000);
    }, 1500);
}

function uploadAvatar() {
    // Create file input
    const input = document.createElement('input');
    input.type = 'file';
    input.accept = 'image/*';
    input.onchange = function(e) {
        const file = e.target.files[0];
        if (file) {
            console.log('Uploading avatar:', file);
            // Handle upload
        }
    };
    input.click();
}

function changePassword() {
    // Redirect to password change page
    window.location.href = '/password/change';
}
</script>
