<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - ImmoPro</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        :root {
            --primary-blue: #2563eb;
            --primary-dark: #1e40af;
            --accent-orange: #f97316;
            --accent-yellow: #fbbf24;
            --success-green: #10b981;
            --error-red: #ef4444;
            --text-primary: #1f2937;
            --text-secondary: #6b7280;
            --text-tertiary: #9ca3af;
            --color-background-primary: #ffffff;
            --color-background-secondary: #f8fafc;
            --color-border-secondary: #e5e7eb;
            --color-border-tertiary: #d1d5db;
            --font-sans: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            --font-mono: 'SF Mono', Monaco, 'Cascadia Code', 'Roboto Mono', Consolas, 'Courier New', monospace;
        }

        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:var(--font-sans);color:var(--text-primary);background:linear-gradient(135deg, #f0f9ff, #e0f2fe);min-height:100vh;display:flex;flex-direction:column}

        .page-wrap{background:var(--color-background-secondary);border-radius:14px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.1);max-width:1000px;width:100%;margin:40px auto}
        .split-layout{display:grid;grid-template-columns:1fr 1fr;min-height:560px}
        .left-panel{padding:40px 36px;display:flex;flex-direction:column;justify-content:center;background:linear-gradient(160deg,var(--primary-dark),var(--primary-blue))}
        .right-panel{display:flex;align-items:center;justify-content:center;padding:32px;background:var(--color-background-primary)}

        .brand-bar{display:flex;align-items:center;gap:8px;margin-bottom:32px}
        .brand-sq{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,var(--primary-blue),var(--accent-orange))}
        .brand-inner{width:18px;height:18px;background:#fff;border-radius:4px;opacity:.9}
        .brand-name{font-size:15px;font-weight:500;color:#fff}

        .panel-title{font-size:24px;font-weight:500;color:#fff;margin-bottom:8px;line-height:1.25}
        .panel-sub{font-size:13px;color:rgba(255,255,255,.7);line-height:1.6;margin-bottom:24px}

        .role-perks{display:flex;flex-direction:column;gap:10px}
        .perk{display:flex;align-items:center;gap:10px;font-size:12px;color:rgba(255,255,255,.85)}
        .perk-icon{width:28px;height:28px;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:13px;flex-shrink:0;background:rgba(255,255,255,.15)}

        .auth-card{background:var(--color-background-primary);border-radius:12px;padding:28px;width:100%;max-width:380px;border:0.5px solid var(--color-border-tertiary)}
        .card-title{font-size:17px;font-weight:500;margin-bottom:4px}
        .card-sub{font-size:12px;color:var(--text-secondary);margin-bottom:20px;line-height:1.5}

        .tabs{display:flex;background:var(--color-background-secondary);border-radius:8px;padding:3px;gap:3px;margin-bottom:16px}
        .tab{flex:1;text-align:center;padding:7px;border-radius:6px;font-size:12px;font-weight:500;cursor:pointer;color:var(--text-secondary);transition:all .15s}
        .tab.on{background:var(--color-background-primary);color:var(--text-primary);border:0.5px solid var(--color-border-tertiary)}

        .field{margin-bottom:12px}
        .fl{font-size:12px;font-weight:500;color:var(--text-secondary);margin-bottom:5px;display:flex;justify-content:space-between}
        .flink{font-size:11px;color:var(--primary-blue);cursor:pointer}
        .inp-w{position:relative}
        .inp{width:100%;height:41px;border:0.5px solid var(--color-border-secondary);border-radius:8px;padding:0 36px 0 12px;font-size:13px;background:var(--color-background-primary);color:var(--text-primary);font-family:var(--font-sans);outline:none;transition:all .2s}
        .inp.li{padding-left:36px}
        .inp:focus{border-color:var(--primary-blue);box-shadow:0 0 0 2px rgba(37,99,235,0.1)}
        .inp.ok{border-color:var(--success-green)}
        .inp-ic{position:absolute;top:50%;transform:translateY(-50%);font-size:14px;color:var(--text-tertiary)}
        .inp-ic.l{left:11px}
        .inp-ic.r{right:11px;cursor:pointer}
        .inp-ic.r.ok{color:var(--success-green)}
        .msg{font-size:11px;margin-top:4px}
        .msg.hint{color:var(--text-tertiary)}
        .msg.ok{color:var(--success-green)}
        .msg.error{color:var(--error-red)}

        .check-r{display:flex;align-items:flex-start;gap:8px;margin-bottom:12px;cursor:pointer}
        .ck{width:16px;height:16px;border-radius:4px;border:0.5px solid var(--color-border-secondary);flex-shrink:0;margin-top:1px;display:flex;align-items:center;justify-content:center;font-size:10px;transition:all .15s}
        .ck.on{background:var(--primary-blue);border-color:var(--primary-blue);color:#fff}
        .ck-text{font-size:12px;color:var(--text-secondary);line-height:1.5}
        .ck-text a{color:var(--primary-blue);text-decoration:none}

        .btn-p{width:100%;height:41px;background:var(--primary-blue);color:#fff;border:none;border-radius:8px;font-size:13px;font-weight:500;cursor:pointer;font-family:var(--font-sans);margin-top:2px;transition:all .15s}
        .btn-p:hover{background:var(--primary-dark);transform:translateY(-1px);box-shadow:0 4px 12px rgba(37,99,235,0.3)}
        .btn-g{width:100%;height:39px;background:transparent;color:var(--text-secondary);border:0.5px solid var(--color-border-secondary);border-radius:8px;font-size:12px;cursor:pointer;font-family:var(--font-sans);display:flex;align-items:center;justify-content:center;gap:7px;margin-top:8px;transition:all .15s}
        .btn-g:hover{border-color:var(--primary-blue);color:var(--primary-blue)}

        .divider{display:flex;align-items:center;gap:8px;margin:12px 0;font-size:11px;color:var(--text-tertiary)}
        .divider::before,.divider::after{content:'';flex:1;height:0.5px;background:var(--color-border-tertiary)}
        .footer-t{text-align:center;font-size:12px;color:var(--text-secondary);margin-top:12px}
        .footer-t a{color:var(--primary-blue);text-decoration:none;font-weight:500}

        @media (max-width: 768px) {
            .split-layout{grid-template-columns:1fr}
            .left-panel{display:none}
            .right-panel{padding:20px}
            .auth-card{max-width:none}
            .page-wrap{margin:20px auto}
        }
    </style>
</head>
<body>
    {{-- Header identique à la page d'accueil --}}
    @include('components.header-welcome')
    
    <main class="main-content">
    <div class="page-wrap">
        <div class="split-layout">
            <!-- Left Panel -->
            <div class="left-panel">
                <div class="brand-bar">
                    <div class="brand-sq">
                        <div class="brand-inner"></div>
                    </div>
                    <div class="brand-name">ImmoPro</div>
                </div>
                <div class="panel-title">Bienvenue sur<br>votre espace</div>
                <div class="panel-sub">Connectez-vous pour accéder à votre tableau de bord et gérer vos biens immobiliers.</div>
                <div class="role-perks">
                    <div class="perk">
                        <div class="perk-icon">🏠</div>
                        Gestion complète des propriétés
                    </div>
                    <div class="perk">
                        <div class="perk-icon">📊</div>
                        Analytics et rapports détaillés
                    </div>
                    <div class="perk">
                        <div class="perk-icon">👥</div>
                        Gestion des clients et prospects
                    </div>
                    <div class="perk">
                        <div class="perk-icon">🔐</div>
                        Sécurité renforcée et 2FA
                    </div>
                    <div class="perk">
                        <div class="perk-icon">📱</div>
                        Application mobile native
                    </div>
                </div>
            </div>

            <!-- Right Panel -->
            <div class="right-panel">
                <div class="auth-card">
                    <div class="card-title">Connexion</div>
                    <div class="card-sub">Accédez à votre compte ImmoPro</div>

                    <div class="tabs">
                        <div class="tab on" onclick="switchTab('email')">Email</div>
                        <div class="tab" onclick="switchTab('phone')">Téléphone</div>
                    </div>

                    <!-- Email Login -->
                    <div id="email-login">
                        <div class="field">
                            <div class="fl">Adresse email</div>
                            <div class="inp-w">
                                <input type="email" class="inp li" id="email" placeholder="exemple@email.com">
                                <span class="inp-ic l">📧</span>
                            </div>
                            <div class="msg hint" id="email-hint">Entrez votre adresse email</div>
                        </div>

                        <div class="field">
                            <div class="fl">Mot de passe <a href="#" class="flink">Mot de passe oublié ?</a></div>
                            <div class="inp-w">
                                <input type="password" class="inp li" id="password" placeholder="••••••••">
                                <span class="inp-ic l">🔒</span>
                                <span class="inp-ic r" onclick="togglePassword()">👁️</span>
                            </div>
                            <div class="msg hint" id="password-hint">Entrez votre mot de passe</div>
                        </div>

                        <div class="check-r" onclick="toggleRemember()">
                            <div class="ck" id="remember-check"></div>
                            <div class="ck-text">Se souvenir de moi pendant 30 jours</div>
                        </div>

                        <button class="btn-p" onclick="login()">Se connecter</button>
                    </div>

                    <!-- Phone Login -->
                    <div id="phone-login" style="display:none;">
                        <div class="field">
                            <div class="fl">Numéro de téléphone</div>
                            <div class="inp-w">
                                <input type="tel" class="inp li" id="phone" placeholder="+237 6XX XXX XXX">
                                <span class="inp-ic l">📱</span>
                            </div>
                            <div class="msg hint" id="phone-hint">Entrez votre numéro de téléphone</div>
                        </div>

                        <div class="field">
                            <div class="fl">Code de vérification</div>
                            <div style="display:flex;gap:6px;justify-content:center;margin:8px 0 14px">
                                <input type="text" maxlength="1" class="cbox" style="width:42px;height:50px;border:0.5px solid var(--color-border-secondary);border-radius:8px;text-align:center;font-size:20px;font-weight:500;background:var(--color-background-primary);color:var(--text-primary);font-family:var(--font-mono);outline:none">
                                <input type="text" maxlength="1" class="cbox" style="width:42px;height:50px;border:0.5px solid var(--color-border-secondary);border-radius:8px;text-align:center;font-size:20px;font-weight:500;background:var(--color-background-primary);color:var(--text-primary);font-family:var(--font-mono);outline:none">
                                <input type="text" maxlength="1" class="cbox" style="width:42px;height:50px;border:0.5px solid var(--color-border-secondary);border-radius:8px;text-align:center;font-size:20px;font-weight:500;background:var(--color-background-primary);color:var(--text-primary);font-family:var(--font-mono);outline:none">
                                <input type="text" maxlength="1" class="cbox" style="width:42px;height:50px;border:0.5px solid var(--color-border-secondary);border-radius:8px;text-align:center;font-size:20px;font-weight:500;background:var(--color-background-primary);color:var(--text-primary);font-family:var(--font-mono);outline:none">
                                <input type="text" maxlength="1" class="cbox" style="width:42px;height:50px;border:0.5px solid var(--color-border-secondary);border-radius:8px;text-align:center;font-size:20px;font-weight:500;background:var(--color-background-primary);color:var(--text-primary);font-family:var(--font-mono);outline:none">
                                <input type="text" maxlength="1" class="cbox" style="width:42px;height:50px;border:0.5px solid var(--color-border-secondary);border-radius:8px;text-align:center;font-size:20px;font-weight:500;background:var(--color-background-primary);color:var(--text-primary);font-family:var(--font-mono);outline:none">
                            </div>
                            <div class="msg hint" id="code-hint">Entrez le code à 6 chiffres reçu par SMS</div>
                        </div>

                        <button class="btn-p" onclick="verifyPhone()">Vérifier et connecter</button>
                        <div class="footer-t">Renvoyer le code dans <span id="timer">30</span>s</div>
                    </div>

                    <div class="divider">ou</div>

                    <button class="btn-g" onclick="socialLogin('google')">
                        <span>🔍</span> Continuer avec Google
                    </button>

                    <div class="footer-t">Pas encore de compte ? <a href="/register">S'inscrire gratuitement</a></div>
                </div>
            </div>
        </div>
    </div>
    </main>
    
    {{-- Footer identique à la page d'accueil --}}
    @include('components.footer-welcome')

    <script>
        let rememberMe = false;
        let phoneTimer = 30;

        function switchTab(tab) {
            const tabs = document.querySelectorAll('.tab');
            const emailLogin = document.getElementById('email-login');
            const phoneLogin = document.getElementById('phone-login');
            
            tabs.forEach(t => t.classList.remove('on'));
            event.target.classList.add('on');
            
            if (tab === 'email') {
                emailLogin.style.display = 'block';
                phoneLogin.style.display = 'none';
            } else {
                emailLogin.style.display = 'none';
                phoneLogin.style.display = 'block';
                startPhoneTimer();
            }
        }

        function togglePassword() {
            const password = document.getElementById('password');
            const icon = event.target;
            
            if (password.type === 'password') {
                password.type = 'text';
                icon.textContent = '👁️‍🗨️';
            } else {
                password.type = 'password';
                icon.textContent = '👁️';
            }
        }

        function toggleRemember() {
            const check = document.getElementById('remember-check');
            rememberMe = !rememberMe;
            
            if (rememberMe) {
                check.classList.add('on');
                check.innerHTML = '✓';
            } else {
                check.classList.remove('on');
                check.innerHTML = '';
            }
        }

        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }

        function validatePassword(password) {
            return password.length >= 8;
        }

        function validatePhone(phone) {
            const re = /^\+?[1-9]\d{1,14}$/;
            return re.test(phone.replace(/\s/g, ''));
        }

        // Real-time validation
        document.getElementById('email').addEventListener('input', function() {
            const email = this.value;
            const hint = document.getElementById('email-hint');
            const icon = this.parentElement.querySelector('.inp-ic.r');
            
            if (email === '') {
                hint.textContent = 'Entrez votre adresse email';
                hint.className = 'msg hint';
                this.classList.remove('ok', 'error');
                if (icon) icon.remove();
            } else if (validateEmail(email)) {
                hint.textContent = 'Email valide';
                hint.className = 'msg ok';
                this.classList.add('ok');
                this.classList.remove('error');
                if (!icon) {
                    const checkIcon = document.createElement('span');
                    checkIcon.className = 'inp-ic r ok';
                    checkIcon.textContent = '✓';
                    this.parentElement.appendChild(checkIcon);
                }
            } else {
                hint.textContent = 'Email invalide';
                hint.className = 'msg error';
                this.classList.add('error');
                this.classList.remove('ok');
                if (icon) icon.remove();
            }
        });

        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const hint = document.getElementById('password-hint');
            
            if (password === '') {
                hint.textContent = 'Entrez votre mot de passe';
                hint.className = 'msg hint';
                this.classList.remove('ok', 'error');
            } else if (validatePassword(password)) {
                hint.textContent = 'Mot de passe valide';
                hint.className = 'msg ok';
                this.classList.add('ok');
                this.classList.remove('error');
            } else {
                hint.textContent = 'Minimum 8 caractères';
                hint.className = 'msg error';
                this.classList.add('error');
                this.classList.remove('ok');
            }
        });

        document.getElementById('phone').addEventListener('input', function() {
            const phone = this.value;
            const hint = document.getElementById('phone-hint');
            
            if (phone === '') {
                hint.textContent = 'Entrez votre numéro de téléphone';
                hint.className = 'msg hint';
                this.classList.remove('ok', 'error');
            } else if (validatePhone(phone)) {
                hint.textContent = 'Numéro valide';
                hint.className = 'msg ok';
                this.classList.add('ok');
                this.classList.remove('error');
            } else {
                hint.textContent = 'Numéro invalide';
                hint.className = 'msg error';
                this.classList.add('error');
                this.classList.remove('ok');
            }
        });

        // Phone verification code inputs
        document.querySelectorAll('.cbox').forEach((input, index) => {
            input.addEventListener('input', function() {
                if (this.value.length === 1) {
                    if (index < document.querySelectorAll('.cbox').length - 1) {
                        document.querySelectorAll('.cbox')[index + 1].focus();
                    }
                }
            });
            
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Backspace' && this.value === '' && index > 0) {
                    document.querySelectorAll('.cbox')[index - 1].focus();
                }
            });
        });

        function startPhoneTimer() {
            phoneTimer = 30;
            const timerElement = document.getElementById('timer');
            
            const interval = setInterval(() => {
                phoneTimer--;
                timerElement.textContent = phoneTimer;
                
                if (phoneTimer <= 0) {
                    clearInterval(interval);
                    timerElement.parentElement.innerHTML = '<a href="#" onclick="resendCode()" style="color: var(--primary-blue);">Renvoyer le code</a>';
                }
            }, 1000);
        }

        function login() {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const rememberMe = document.getElementById('remember') ? document.getElementById('remember').checked : false;
            
            if (!validateEmail(email) || !validatePassword(password)) {
                alert('Veuillez corriger les erreurs dans le formulaire');
                return;
            }
            
            // Show loading state
            const button = event.target;
            button.textContent = 'Connexion en cours...';
            button.disabled = true;
            
            // Create form data
            const formData = new FormData();
            formData.append('email', email);
            formData.append('password', password);
            formData.append('remember_me', rememberMe);
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
            
            // Submit form using fetch
            fetch('/api/web/auth/login', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Successful login, redirect to dashboard
                    window.location.href = data.redirect || '/dashboard';
                } else {
                    // Login failed
                    button.textContent = 'Connexion';
                    button.style.background = '';
                    button.disabled = false;
                    alert(data.message || 'Email ou mot de passe incorrect');
                }
            })
            .catch(error => {
                console.error('Login error:', error);
                button.textContent = 'Connexion';
                button.style.background = '';
                button.disabled = false;
                alert('Erreur de connexion au serveur. Veuillez réessayer.');
            });
        }

        function verifyPhone() {
            const code = Array.from(document.querySelectorAll('.cbox')).map(input => input.value).join('');
            
            if (code.length !== 6) {
                document.getElementById('code-hint').textContent = 'Veuillez entrer les 6 chiffres';
                document.getElementById('code-hint').className = 'msg error';
                return;
            }
            
            // Simulate verification
            const button = event.target;
            button.textContent = 'Vérification...';
            button.disabled = true;
            
            setTimeout(() => {
                button.textContent = '✓ Vérifié';
                button.style.background = 'var(--success-green)';
                
                setTimeout(() => {
                    window.location.href = '/dashboard';
                }, 1000);
            }, 1500);
        }

        function resendCode() {
            startPhoneTimer();
            // Simulate sending code
            console.log('Code resent');
        }

        function socialLogin(provider) {
            console.log('Social login with:', provider);
            // Implement social login
        }
    </script>
</body>
</html>
