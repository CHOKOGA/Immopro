<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription - ImmoPro</title>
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

        .page-tabs{display:flex;flex-direction:column;gap:20px;margin-bottom:20px;justify-content:center}
        .register-title{color:var(--primary-blue);font-size:24px;font-weight:600;text-align:center;margin:0;padding:0}
        .tabs-container{display:flex;gap:6px;flex-wrap:wrap;justify-content:center}
        .ptab{padding:8px 16px;border-radius:999px;font-size:12px;font-weight:500;cursor:pointer;border:0.5px solid var(--color-border-secondary);background:var(--color-background-primary);color:var(--text-secondary);transition:all .15s;text-align:center}
        .ptab.on{background:var(--primary-blue);color:#fff;border-color:var(--primary-blue)}

        .view{display:none}
        .view.on{display:block}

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

        .role-badge{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:999px;font-size:11px;font-weight:500;margin-bottom:14px}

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

        .phone-row{display:flex}
        .phone-cc{height:41px;min-width:68px;border:0.5px solid var(--color-border-secondary);border-right:none;border-radius:8px 0 0 8px;display:flex;align-items:center;justify-content:center;font-size:12px;background:var(--color-background-secondary);color:var(--text-secondary);flex-shrink:0;cursor:pointer;gap:2px}
        .phone-in{flex:1;height:41px;border:0.5px solid var(--color-border-secondary);border-radius:0 8px 8px 0;padding:0 12px;font-size:13px;font-family:var(--font-sans);background:var(--color-background-primary);color:var(--text-primary);outline:none}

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

        .steps{display:flex;align-items:center;gap:0;margin-bottom:16px}
        .stp{width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:500;flex-shrink:0}
        .stp.done{background:var(--primary-blue);color:#fff}
        .stp.act{background:#E6F1FB;color:var(--primary-blue);border:1.5px solid var(--primary-blue)}
        .stp.todo{background:var(--color-background-secondary);color:var(--text-tertiary);border:0.5px solid var(--color-border-tertiary)}
        .sline{flex:1;height:1px;background:var(--color-border-tertiary)}
        .sline.done{background:var(--primary-blue)}

        .role-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:12px}
        .ro{border:0.5px solid var(--color-border-secondary);border-radius:8px;padding:9px 8px;text-align:center;cursor:pointer;transition:all .15s}
        .ro:hover{border-color:var(--primary-blue)}
        .ro.sel{border-color:var(--primary-blue);background:#E6F1FB}
        .ro-ic{font-size:18px;margin-bottom:4px}
        .ro-name{font-size:11px;font-weight:500;color:var(--text-secondary)}
        .ro-desc{font-size:10px;color:var(--text-tertiary);margin-top:1px}
        .ro.sel .ro-name{color:#0C447C}

        .info-box{border-radius:8px;padding:9px 12px;font-size:11px;margin-bottom:12px;line-height:1.55}
        .ib-blue{background:#E6F1FB;color:#0C447C;border:0.5px solid #85B7EB}
        .ib-amber{background:#FAEEDA;color:#633806;border:0.5px solid #FAC775}
        .ib-green{background:#EAF3DE;color:#27500A;border:0.5px solid #97C459}

        .upload-zone{border:0.5px dashed var(--color-border-secondary);border-radius:8px;padding:14px;text-align:center;cursor:pointer;background:var(--color-background-secondary);margin-bottom:10px}
        .uz-ic{font-size:20px;margin-bottom:4px}
        .uz-title{font-size:12px;font-weight:500;margin-bottom:2px}
        .uz-sub{font-size:10px;color:var(--text-tertiary)}

        .code-row{display:flex;gap:6px;justify-content:center;margin:8px 0 14px}
        .cbox{width:42px;height:50px;border:0.5px solid var(--color-border-secondary);border-radius:8px;text-align:center;font-size:20px;font-weight:500;background:var(--color-background-primary);color:var(--text-primary);font-family:var(--font-mono);outline:none}
        .cbox.filled{border-color:var(--primary-blue);background:#E6F1FB15;color:var(--primary-blue)}

        .sel-w{position:relative}
        .sel-w::after{content:'▾';position:absolute;right:10px;top:50%;transform:translateY(-50%);font-size:10px;color:var(--text-tertiary);pointer-events:none}
        select.inp{appearance:none;padding-right:28px}

        .strength{display:flex;gap:3px;margin-top:5px}
        .seg{flex:1;height:3px;border-radius:2px;background:var(--color-background-secondary)}
        .s4{background:var(--success-green)}
        .str-lbl{font-size:10px;color:#3B6D11;margin-top:3px}

        .doc-checks{display:flex;flex-direction:column;gap:6px;margin-bottom:12px}
        .dc-row{display:flex;align-items:center;gap:8px;font-size:12px}
        .dc-box{width:16px;height:16px;border-radius:3px;border:0.5px solid var(--color-border-secondary);flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:10px}
        .dc-box.y{background:#EAF3DE;border-color:#97C459;color:#3B6D11}
        .dc-box.n{background:var(--color-background-secondary)}
        .dc-lbl{color:var(--text-secondary)}
        .dc-lbl.done{color:var(--text-tertiary);text-decoration:line-through}

        .tag-row{display:flex;gap:5px;flex-wrap:wrap;margin-bottom:10px}
        .tag{font-size:11px;padding:4px 10px;border-radius:999px;border:0.5px solid var(--color-border-secondary);cursor:pointer;background:var(--color-background-primary);color:var(--text-secondary)}
        .tag.on{background:#E6F1FB;border-color:var(--primary-blue);color:#0C447C}

        @media (max-width: 768px) {
            .split-layout{grid-template-columns:1fr}
            .left-panel{display:none}
            .right-panel{padding:20px}
            .auth-card{max-width:none}
            .role-grid{grid-template-columns:1fr}
            .page-wrap{margin:20px auto}
        }
    </style>
</head>
<body>
    {{-- Header identique à la page d'accueil --}}
    @include('components.header-welcome')

    <main class="main-content">
    <div class="page-tabs">
        <h2 class="register-title">S'inscrire en tant que</h2>
        <div class="tabs-container">
            <div class="ptab on" onclick="show('acheteur')">Acheteur / Locataire</div>
            <div class="ptab" onclick="show('proprietaire')">Propriétaire</div>
            <div class="ptab" onclick="show('agence')">Agence / Promoteur</div>
            <div class="ptab" onclick="show('legal')">Conseiller juridique</div>
        </div>
    </div>

    <!-- ══════════════ ACHETEUR ══════════════ -->
    <div class="view on" id="v-acheteur">
        <div class="page-wrap">
            <div class="split-layout">
                <div class="left-panel" style="background:linear-gradient(160deg,var(--primary-dark),var(--primary-blue))">
                    <div class="brand-bar">
                        <div class="brand-sq" style="background:rgba(255,255,255,.2)"><div class="brand-inner"></div></div>
                        <div class="brand-name">ImmoPro</div>
                    </div>
                    <div class="panel-title">Trouvez le bien<br>de vos rêves</div>
                    <div class="panel-sub">Recherchez parmi 2 380 biens vérifiés juridiquement. Réservez en 72h, payez via Mobile Money.</div>
                    <div class="role-perks">
                        <div class="perk"><div class="perk-icon">🔍</div>Accès à tous les biens publiés</div>
                        <div class="perk"><div class="perk-icon">⏱</div>Réservation 72h gratuite</div>
                        <div class="perk"><div class="perk-icon">📱</div>Paiement MTN / Orange Money</div>
                        <div class="perk"><div class="perk-icon">✦</div>Recommandations IA personnalisées</div>
                        <div class="perk"><div class="perk-icon">📅</div>Planification de visites en ligne</div>
                    </div>
                </div>
                <div class="right-panel">
                    <div class="auth-card">
                        <div class="role-badge" style="background:#E6F1FB;color:#0C447C">🔍 Compte Acheteur / Locataire</div>
                        <div class="card-title">Créer mon compte</div>
                        <div class="card-sub">Inscription gratuite · Aucune carte bancaire requise</div>

                        <div class="steps">
                            <div class="stp act">1</div><div class="sline"></div>
                            <div class="stp todo">2</div>
                        </div>

                        <!-- Étape 1: Informations personnelles -->
                        <div id="step1-acheteur" class="step-content">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                                <div class="field" style="margin-bottom:0">
                                    <div class="fl">Prénom <span style="color:var(--error-red)">*</span></div>
                                    <input class="inp" id="prenom-acheteur" placeholder="Jean">
                                </div>
                                <div class="field" style="margin-bottom:0">
                                    <div class="fl">Nom <span style="color:var(--error-red)">*</span></div>
                                    <input class="inp" id="nom-acheteur" placeholder="Dupont">
                                </div>
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px">
                                <div class="field" style="margin-bottom:0">
                                    <div class="fl">Date de naissance <span style="color:var(--error-red)">*</span></div>
                                    <input class="inp" type="date" id="birth-date-acheteur">
                                </div>
                                <div class="field" style="margin-bottom:0">
                                    <div class="fl">Sexe <span style="color:var(--error-red)">*</span></div>
                                    <div class="sel-w"><select class="inp" id="gender-acheteur">
                                        <option value="">Sélectionner</option>
                                        <option value="male">Homme</option>
                                        <option value="female">Femme</option>
                                        <option value="other">Autre</option>
                                    </select></div>
                                </div>
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Email <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" type="email" id="email-acheteur" placeholder="jean.dupont@email.com">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Téléphone <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" type="tel" id="phone-acheteur" placeholder="+237 6XX XXX XXX">
                            </div>

                            <button class="btn-p" style="width:100%;margin-top:20px" onclick="nextStep('acheteur')">
                                Continuer →
                            </button>
                        </div>

                        <!-- Étape 2: Mot de passe et finalisation -->
                        <div id="step2-acheteur" class="step-content" style="display:none">
                            <div class="field">
                                <div class="fl">Mot de passe <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" type="password" id="password-acheteur" placeholder="••••••••">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Confirmer le mot de passe <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" type="password" id="password-confirm-acheteur" placeholder="••••••••">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Pays de résidence <span style="color:var(--error-red)">*</span></div>
                                <div class="sel-w"><select class="inp" id="country-acheteur">
                                    <option value="CM">🇨🇲 Cameroun</option>
                                    <option value="CI">🇨🇮 Côte d'Ivoire</option>
                                    <option value="SN">🇸🇳 Sénégal</option>
                                </select></div>
                            </div>

                            <div class="field" style="margin-top:10px">
                                <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-secondary)">
                                    <input type="checkbox" id="terms-acheteur" style="margin:0">
                                    J'accepte les <a href="#" style="color:var(--primary-blue)">conditions d'utilisation</a> et la <a href="#" style="color:var(--primary-blue)">politique de confidentialité</a>
                                </label>
                            </div>

                            <button class="btn-p" style="width:100%;margin-top:20px" onclick="submitRegistration()">
                                Créer mon compte ✓
                            </button>

                            <div style="text-align:center;margin-top:15px">
                                <a href="#" onclick="prevStep('acheteur')" style="color:var(--text-secondary);font-size:13px;text-decoration:none">← Retour</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══════════════ PROPRIÉTAIRE ══════════════ -->
    <div class="view" id="v-proprietaire">
        <div class="page-wrap">
            <div class="split-layout">
                <div class="left-panel" style="background:linear-gradient(160deg,#047857,#10b981)">
                    <div class="brand-bar">
                        <div class="brand-sq" style="background:rgba(255,255,255,.2)"><div class="brand-inner"></div></div>
                        <div class="brand-name">ImmoPro</div>
                    </div>
                    <div class="panel-title">Gérez vos biens<br>en toute simplicité</div>
                    <div class="panel-sub">Publiez vos annonces, gérez les locataires, suivez les paiements. Tout en une plateforme.</div>
                    <div class="role-perks">
                        <div class="perk"><div class="perk-icon">📊</div>Tableau de bord complet</div>
                        <div class="perk"><div class="perk-icon">📸</div>Photos illimitées par bien</div>
                        <div class="perk"><div class="perk-icon">💰</div>Paiements automatisés</div>
                        <div class="perk"><div class="perk-icon">📈</div>Analytics avancés</div>
                        <div class="perk"><div class="perk-icon">🔔</div>Notifications en temps réel</div>
                    </div>
                </div>
                <div class="right-panel">
                    <div class="auth-card">
                        <div class="role-badge" style="background:#EAF3DE;color:#27500A">🏠 Compte Propriétaire</div>
                        <div class="card-title">Créer mon compte</div>
                        <div class="card-sub">Gestion gratuite jusqu'à 3 biens</div>

                        <div class="steps">
                            <div class="stp act">1</div><div class="sline"></div>
                            <div class="stp todo">2</div>
                        </div>

                        <!-- Étape 1: Informations personnelles -->
                        <div id="step1-proprietaire" class="step-content">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                                <div class="field" style="margin-bottom:0">
                                    <div class="fl">Prénom <span style="color:var(--error-red)">*</span></div>
                                    <input class="inp" id="prenom-proprietaire" placeholder="Marie">
                                </div>
                                <div class="field" style="margin-bottom:0">
                                    <div class="fl">Nom <span style="color:var(--error-red)">*</span></div>
                                    <input class="inp" id="nom-proprietaire" placeholder="Tchuisseu">
                                </div>
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px">
                                <div class="field" style="margin-bottom:0">
                                    <div class="fl">Date de naissance <span style="color:var(--error-red)">*</span></div>
                                    <input class="inp" type="date" id="birth-date-proprietaire">
                                </div>
                                <div class="field" style="margin-bottom:0">
                                    <div class="fl">Sexe <span style="color:var(--error-red)">*</span></div>
                                    <div class="sel-w"><select class="inp" id="gender-proprietaire">
                                        <option value="">Sélectionner</option>
                                        <option value="male">Homme</option>
                                        <option value="female">Femme</option>
                                        <option value="other">Autre</option>
                                    </select></div>
                                </div>
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Email <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" type="email" id="email-proprietaire" placeholder="marie.tchuisseu@email.com">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Téléphone <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" type="tel" id="phone-proprietaire" placeholder="+237 6XX XXX XXX">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Type de propriétaire <span style="color:var(--error-red)">*</span></div>
                                <div class="role-grid">
                                    <div class="ro sel" onclick="selectOwnerType(this, 'individual')">
                                        <div class="ro-ic">👤</div>
                                        <div class="ro-name">Particulier</div>
                                    </div>
                                    <div class="ro" onclick="selectOwnerType(this, 'company')">
                                        <div class="ro-ic">🏢</div>
                                        <div class="ro-name">Professionnel</div>
                                    </div>
                                </div>
                            </div>

                            <button class="btn-p" style="width:100%;margin-top:20px" onclick="nextStep('proprietaire')">
                                Continuer →
                            </button>
                        </div>

                        <!-- Étape 2: Mot de passe et finalisation -->
                        <div id="step2-proprietaire" class="step-content" style="display:none">
                            <div class="field">
                                <div class="fl">Mot de passe <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" type="password" id="password-proprietaire" placeholder="••••••••">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Confirmer le mot de passe <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" type="password" id="password-confirm-proprietaire" placeholder="••••••••">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Pays de résidence <span style="color:var(--error-red)">*</span></div>
                                <div class="sel-w"><select class="inp" id="country-proprietaire">
                                    <option value="CM">🇨🇲 Cameroun</option>
                                    <option value="CI">🇨🇮 Côte d'Ivoire</option>
                                    <option value="SN">🇸🇳 Sénégal</option>
                                </select></div>
                            </div>

                            <div id="company-fields" style="display:none">
                                <div class="field" style="margin-top:10px">
                                    <div class="fl">Nom de l'entreprise</div>
                                    <input class="inp" id="company-name-proprietaire" placeholder="ImmoPro Agency">
                                </div>

                                <div class="field" style="margin-top:10px">
                                    <div class="fl">Numéro d'enregistrement</div>
                                    <input class="inp" id="company-registration-proprietaire" placeholder="RC-DOU-2024-001">
                                </div>
                            </div>

                            <div class="field" style="margin-top:10px">
                                <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-secondary)">
                                    <input type="checkbox" id="terms-proprietaire" style="margin:0">
                                    J'accepte les <a href="#" style="color:var(--primary-blue)">conditions d'utilisation</a> et la <a href="#" style="color:var(--primary-blue)">politique de confidentialité</a>
                                </label>
                            </div>

                            <div class="info-box ib-blue" style="margin-top:10px">
                                📋 Documents requis pour la vérification : Pièce d'identité, Justificatif de domicile, Attestation de propriété
                            </div>

                            <button class="btn-p" style="width:100%;margin-top:20px" onclick="submitRegistration()">
                                Créer mon compte ✓
                            </button>

                            <div style="text-align:center;margin-top:15px">
                                <a href="#" onclick="prevStep('proprietaire')" style="color:var(--text-secondary);font-size:13px;text-decoration:none">← Retour</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══════════════ AGENCE ══════════════ -->
    <div class="view" id="v-agence">
        <div class="page-wrap">
            <div class="split-layout">
                <div class="left-panel" style="background:linear-gradient(160deg,#7c3aed,#a855f7)">
                    <div class="brand-bar">
                        <div class="brand-sq" style="background:rgba(255,255,255,.2)"><div class="brand-inner"></div></div>
                        <div class="brand-name">ImmoPro</div>
                    </div>
                    <div class="panel-title">Développez votre<br>activité immobilière</div>
                    <div class="panel-sub">Outils professionnels pour agences et promoteurs. Gérez vos agents, vos biens et vos clients.</div>
                    <div class="role-perks">
                        <div class="perk"><div class="perk-icon">👥</div>Gestion multi-agents</div>
                        <div class="perk"><div class="perk-icon">🏢</div>Portefeuille illimité</div>
                        <div class="perk"><div class="perk-icon">📊</div>Rapports personnalisés</div>
                        <div class="perk"><div class="perk-icon">🎯</div>Leads qualifiés</div>
                        <div class="perk"><div class="perk-icon">API</div>Intégrations tierces</div>
                    </div>
                </div>
                <div class="right-panel">
                    <div class="auth-card">
                        <div class="role-badge" style="background:#F3E8FF;color:#5B21B6">🏢 Compte Agence / Promoteur</div>
                        <div class="card-title">Créer mon compte</div>
                        <div class="card-sub">Essai gratuit 14 jours · Pas de carte bancaire</div>

                        <div class="steps">
                            <div class="stp act">1</div><div class="sline"></div>
                            <div class="stp todo">2</div><div class="sline"></div>
                            <div class="stp todo">3</div>
                        </div>

                        <div class="field">
                            <div class="fl">Nom de l'agence <span style="color:var(--error-red)">*</span></div>
                            <div class="inp-w">
                                <input class="inp" id="nom-agence" placeholder="ImmoPro Cameroun">
                                <span class="inp-ic l">🏢</span>
                            </div>
                        </div>

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                            <div class="field" style="margin-bottom:0">
                                <div class="fl">Responsable <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" id="responsable" placeholder="Pierre Assomo">
                            </div>
                            <div class="field" style="margin-bottom:0">
                                <div class="fl">Téléphone</div>
                                <input class="inp" id="tel-agence" placeholder="+237 6XX XXX XXX">
                            </div>
                        </div>

                        <div class="field">
                            <div class="fl">Email professionnel <span style="color:var(--error-red)">*</span></div>
                            <div class="inp-w">
                                <input type="email" class="inp li" id="email-agence" placeholder="contact@immopro.cm">
                                <span class="inp-ic l">📧</span>
                            </div>
                        </div>

                        <div class="field">
                            <div class="fl">Nombre d'agents</div>
                            <div class="sel-w"><select class="inp"><option>1-5 agents</option><option>6-20 agents</option><option>21-50 agents</option><option>50+ agents</option></select></div>
                        </div>

                        <div class="info-box ib-amber">
                            ⚠️ Vérification obligatoire : Registre de commerce, Agréation professionnelle, Assurance RC Pro
                        </div>

                        <button class="btn-p" onclick="nextStep()">Continuer →</button>
                        <div class="footer-t">Déjà inscrit ? <a href="/login">Se connecter</a></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══════════════ CONSEILLER JURIDIQUE ══════════════ -->
    <div class="view" id="v-legal">
        <div class="page-wrap">
            <div class="split-layout">
                <div class="left-panel" style="background:linear-gradient(160deg,#dc2626,#ef4444)">
                    <div class="brand-bar">
                        <div class="brand-sq" style="background:rgba(255,255,255,.2)"><div class="brand-inner"></div></div>
                        <div class="brand-name">ImmoPro</div>
                    </div>
                    <div class="panel-title">Accompagnement<br>juridique immobilier</div>
                    <div class="panel-sub">Validez des transactions, rédigez des contrats, conseillez les clients. Rejoignez notre réseau.</div>
                    <div class="role-perks">
                        <div class="perk"><div class="perk-icon">⚖️</div>Validation légale des biens</div>
                        <div class="perk"><div class="perk-icon">📄</div>Modèles de contrats</div>
                        <div class="perk"><div class="perk-icon">🔍</div>Vérification documents</div>
                        <div class="perk"><div class="perk-icon">💼</div>Clients qualifiés</div>
                        <div class="perk"><div class="perk-icon">🏆</div>Profile certifié</div>
                    </div>
                </div>
                <div class="right-panel">
                    <div class="auth-card">
                        <div class="role-badge" style="background:#FEE2E2;color:#991B1B">⚖️ Compte Conseiller Juridique</div>
                        <div class="card-title">Créer mon compte</div>
                        <div class="card-sub">Commission sur chaque validation · Réseau exclusif</div>

                        <div class="steps">
                            <div class="stp act">1</div><div class="sline"></div>
                            <div class="stp todo">2</div>
                        </div>

                        <!-- Étape 1: Informations personnelles -->
                        <div id="step1-legal" class="step-content">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                                <div class="field" style="margin-bottom:0">
                                    <div class="fl">Prénom <span style="color:var(--error-red)">*</span></div>
                                    <input class="inp" id="prenom-legal" placeholder="Jean">
                                </div>
                                <div class="field" style="margin-bottom:0">
                                    <div class="fl">Nom <span style="color:var(--error-red)">*</span></div>
                                    <input class="inp" id="nom-legal" placeholder="Mbarga">
                                </div>
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px">
                                <div class="field" style="margin-bottom:0">
                                    <div class="fl">Date de naissance <span style="color:var(--error-red)">*</span></div>
                                    <input class="inp" type="date" id="birth-date-legal">
                                </div>
                                <div class="field" style="margin-bottom:0">
                                    <div class="fl">Sexe <span style="color:var(--error-red)">*</span></div>
                                    <div class="sel-w"><select class="inp" id="gender-legal">
                                        <option value="">Sélectionner</option>
                                        <option value="male">Homme</option>
                                        <option value="female">Femme</option>
                                        <option value="other">Autre</option>
                                    </select></div>
                                </div>
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Email professionnel <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" type="email" id="email-legal" placeholder="jean.mbarga@avocat.cm">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Téléphone <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" type="tel" id="phone-legal" placeholder="+237 6XX XXX XXX">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Titre professionnel <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" id="professional-title-legal" placeholder="Avocat, Notaire, etc.">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Numéro d'inscription <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" id="bar-number-legal" placeholder="N° Barreau / Ordre">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Spécialisation</div>
                                <div class="tag-row">
                                    <div class="tag on" onclick="toggleTag(this)">Droit immobilier</div>
                                    <div class="tag" onclick="toggleTag(this)">Urbanisme</div>
                                    <div class="tag" onclick="toggleTag(this)">Copropriété</div>
                                </div>
                            </div>

                            <button class="btn-p" style="width:100%;margin-top:20px" onclick="nextStep('legal')">
                                Continuer →
                            </button>
                        </div>

                        <!-- Étape 2: Mot de passe et finalisation -->
                        <div id="step2-legal" class="step-content" style="display:none">
                            <div class="field">
                                <div class="fl">Mot de passe <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" type="password" id="password-legal" placeholder="••••••••">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Confirmer le mot de passe <span style="color:var(--error-red)">*</span></div>
                                <input class="inp" type="password" id="password-confirm-legal" placeholder="••••••••">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Pays de résidence <span style="color:var(--error-red)">*</span></div>
                                <div class="sel-w"><select class="inp" id="country-legal">
                                    <option value="CM">🇨🇲 Cameroun</option>
                                    <option value="CI">🇨� Côte d'Ivoire</option>
                                    <option value="SN">🇸🇳 Sénégal</option>
                                </select></div>
                            </div>

                            <div class="field" style="margin-top:10px">
                                <div class="fl">Années d'expérience</div>
                                <input class="inp" type="number" id="experience-years-legal" placeholder="15" min="0" max="50">
                            </div>

                            <div class="field" style="margin-top:10px">
                                <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-secondary)">
                                    <input type="checkbox" id="terms-legal" style="margin:0">
                                    J'accepte les <a href="#" style="color:var(--primary-blue)">conditions d'utilisation</a> et la <a href="#" style="color:var(--primary-blue)">politique de confidentialité</a>
                                </label>
                            </div>

                            <div class="info-box ib-green" style="margin-top:10px">
                                ✅ Documents requis : Diplôme, Certificat d'inscription, Assurance professionnelle, Attestation de compétence
                            </div>

                            <button class="btn-p" style="width:100%;margin-top:20px" onclick="submitRegistration()">
                                Créer mon compte ✓
                            </button>

                            <div style="text-align:center;margin-top:15px">
                                <a href="#" onclick="prevStep('legal')" style="color:var(--text-secondary);font-size:13px;text-decoration:none">← Retour</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentView = 'acheteur';
        let currentStep = 1;

        function show(view) {
            // Hide all views
            document.querySelectorAll('.view').forEach(v => v.classList.remove('on'));
            document.querySelectorAll('.ptab').forEach(t => t.classList.remove('on'));
            
            // Show selected view
            document.getElementById('v-' + view).classList.add('on');
            event.target.classList.add('on');
            currentView = view;
            currentStep = 1;
            updateSteps();
            showStepContent();
        }

        function updateSteps() {
            const steps = document.querySelectorAll('.stp');
            const lines = document.querySelectorAll('.sline');
            
            steps.forEach((step, index) => {
                step.classList.remove('done', 'act', 'todo');
                lines.forEach(line => line.classList.remove('done'));
                
                if (index < currentStep - 1) {
                    step.classList.add('done');
                    if (lines[index]) lines[index].classList.add('done');
                } else if (index === currentStep - 1) {
                    step.classList.add('act');
                } else {
                    step.classList.add('todo');
                }
            });
        }

        function showStepContent() {
            // Hide all step contents for current view
            document.querySelectorAll(`#v-${currentView} .step-content`).forEach(step => {
                step.style.display = 'none';
            });
            
            // Show current step
            const currentStepElement = document.getElementById(`step${currentStep}-${currentView}`);
            if (currentStepElement) {
                currentStepElement.style.display = 'block';
            }
        }

        function nextStep(view) {
            currentView = view;
            
            // Validate current step
            if (validateCurrentStep()) {
                currentStep++;
                updateSteps();
                
                if (currentStep > 2) {
                    // Submit form
                    submitRegistration();
                } else {
                    // Show next step content
                    showStepContent();
                }
            }
        }

        function prevStep(view) {
            currentView = view;
            currentStep--;
            updateSteps();
            showStepContent();
        }

        function validateCurrentStep() {
            let isValid = true;
            
            if (currentStep === 1) {
                // Validate step 1 fields
                const firstName = document.getElementById(`prenom-${currentView}`);
                const lastName = document.getElementById(`nom-${currentView}`);
                const birthDate = document.getElementById(`birth-date-${currentView}`);
                const gender = document.getElementById(`gender-${currentView}`);
                const email = document.getElementById(`email-${currentView}`);
                const phone = document.getElementById(`phone-${currentView}`);
                
                // Basic validation
                if (!firstName || !firstName.value.trim()) {
                    showError(firstName, 'Prénom requis');
                    isValid = false;
                }
                
                if (!lastName || !lastName.value.trim()) {
                    showError(lastName, 'Nom requis');
                    isValid = false;
                }
                
                if (!birthDate || !birthDate.value) {
                    showError(birthDate, 'Date de naissance requise');
                    isValid = false;
                }
                
                if (!gender || !gender.value) {
                    showError(gender, 'Sexe requis');
                    isValid = false;
                }
                
                if (!email || !email.value.trim() || !isValidEmail(email.value)) {
                    showError(email, 'Email valide requis');
                    isValid = false;
                }
                
                if (!phone || !phone.value.trim()) {
                    showError(phone, 'Téléphone requis');
                    isValid = false;
                }
                
                // Role-specific validation
                if (currentView === 'proprietaire') {
                    const ownerType = document.querySelector('.ro.sel');
                    if (!ownerType) {
                        isValid = false;
                        alert('Veuillez sélectionner un type de propriétaire');
                    }
                }
                
                if (currentView === 'legal') {
                    const professionalTitle = document.getElementById('professional-title-legal');
                    const barNumber = document.getElementById('bar-number-legal');
                    
                    if (!professionalTitle || !professionalTitle.value.trim()) {
                        showError(professionalTitle, 'Titre professionnel requis');
                        isValid = false;
                    }
                    
                    if (!barNumber || !barNumber.value.trim()) {
                        showError(barNumber, 'Numéro d\'inscription requis');
                        isValid = false;
                    }
                }
            } else if (currentStep === 2) {
                // Validate step 2 fields
                const password = document.getElementById(`password-${currentView}`);
                const passwordConfirm = document.getElementById(`password-confirm-${currentView}`);
                const country = document.getElementById(`country-${currentView}`);
                const terms = document.getElementById(`terms-${currentView}`);
                
                if (!password || password.value.length < 8) {
                    showError(password, 'Mot de passe minimum 8 caractères');
                    isValid = false;
                }
                
                if (!passwordConfirm || password.value !== passwordConfirm.value) {
                    showError(passwordConfirm, 'Les mots de passe ne correspondent pas');
                    isValid = false;
                }
                
                if (!country || !country.value) {
                    showError(country, 'Pays requis');
                    isValid = false;
                }
                
                if (!terms || !terms.checked) {
                    alert('Veuillez accepter les conditions d\'utilisation');
                    isValid = false;
                }
            }
            
            return isValid;
        }

        function showError(element, message) {
            element.style.borderColor = 'var(--error-red)';
            element.title = message;
            setTimeout(() => {
                element.style.borderColor = '';
                element.title = '';
            }, 3000);
        }

        function isValidEmail(email) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        }

        function selectOwnerType(element, type) {
            document.querySelectorAll('.ro').forEach(ro => ro.classList.remove('sel'));
            element.classList.add('sel');
            
            // Show/hide company fields
            const companyFields = document.getElementById('company-fields');
            if (type === 'company') {
                companyFields.style.display = 'block';
            } else {
                companyFields.style.display = 'none';
            }
        }

        function toggleTag(element) {
            element.classList.toggle('on');
        }

        function submitRegistration() {
            const button = event.target;
            button.textContent = 'Inscription en cours...';
            button.disabled = true;
            
            // Collect form data
            const formData = {
                first_name: document.getElementById(`prenom-${currentView}`).value,
                last_name: document.getElementById(`nom-${currentView}`).value,
                birth_date: document.getElementById(`birth-date-${currentView}`).value,
                gender: document.getElementById(`gender-${currentView}`).value,
                email: document.getElementById(`email-${currentView}`).value,
                phone: document.getElementById(`phone-${currentView}`).value,
                password: document.getElementById(`password-${currentView}`).value,
                password_confirmation: document.getElementById(`password-confirm-${currentView}`).value,
                role: currentView === 'acheteur' ? 'client' : currentView === 'proprietaire' ? 'owner' : 'legal_advisor',
                accept_terms: true,
            };
            
            // Add role-specific data
            if (currentView === 'proprietaire') {
                const selectedType = document.querySelector('.ro.sel');
                formData.business_type = selectedType ? 'company' : 'individual';
                
                if (formData.business_type === 'company') {
                    formData.company_name = document.getElementById('company-name-proprietaire').value;
                    formData.company_registration = document.getElementById('company-registration-proprietaire').value;
                }
            }
            
            if (currentView === 'legal') {
                formData.professional_title = document.getElementById('professional-title-legal').value;
                formData.bar_number = document.getElementById('bar-number-legal').value;
                formData.experience_years = document.getElementById('experience-years-legal').value;
                
                // Collect specializations
                const specializations = [];
                document.querySelectorAll('#step1-legal .tag.on').forEach(tag => {
                    specializations.push(tag.textContent.trim());
                });
                formData.specialization = specializations.join(', ');
            }
            
            // Make API call
            fetch('/api/web/auth/register', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    button.textContent = '✓ Compte créé avec succès';
                    button.style.background = 'var(--success-green)';
                    
                    setTimeout(() => {
                        // Redirect to login page after successful registration
                        window.location.href = '/login';
                    }, 1500);
                } else {
                    button.textContent = 'Erreur lors de l\'inscription';
                    button.style.background = 'var(--error-red)';
                    button.disabled = false;
                    
                    // Show error message
                    const errorMsg = data.message || 'Une erreur est survenue';
                    alert(errorMsg);
                    
                    setTimeout(() => {
                        button.textContent = 'Créer mon compte ✓';
                        button.style.background = '';
                    }, 3000);
                }
            })
            .catch(error => {
                console.error('Registration error:', error);
                button.textContent = 'Erreur de connexion';
                button.style.background = 'var(--error-red)';
                button.disabled = false;
                
                alert('Erreur de connexion au serveur. Veuillez réessayer.');
                
                setTimeout(() => {
                    button.textContent = 'Créer mon compte ✓';
                    button.style.background = '';
                }, 3000);
            });
        }

        // Phone number formatting
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('input[type="tel"]').forEach(input => {
                input.addEventListener('input', function() {
                    let value = this.value.replace(/\s/g, '');
                    
                    // Format as +237 6XX XXX XXX
                    if (value.startsWith('+237')) {
                        value = value.substring(4);
                    }
                    
                    if (value.length >= 6) {
                        value = value.substring(0, 3) + ' ' + value.substring(3, 6) + ' ' + value.substring(6);
                    } else if (value.length >= 3) {
                        value = value.substring(0, 3) + ' ' + value.substring(3);
                    }
                    
                    this.value = value;
                });
            });
        });
    </script>
    
    </main>
    
    {{-- Footer identique à la page d'accueil --}}
    @include('components.footer-welcome')
</body>
</html>
