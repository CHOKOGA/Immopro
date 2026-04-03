<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajouter une propriété - ImmoPro</title>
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

        /* Page Header */
        .page-header {
            margin-bottom: 40px;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .page-subtitle {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        /* Form Container */
        .form-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .form-header {
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-dark));
            color: white;
            padding: 24px 30px;
        }

        .form-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .form-header p {
            opacity: 0.9;
            font-size: 0.95rem;
        }

        .form-body {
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

        .form-grid-3 {
            grid-template-columns: repeat(3, 1fr);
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

        .form-input.error,
        .form-select.error,
        .form-textarea.error {
            border-color: var(--error-red);
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
        }

        .form-textarea {
            resize: vertical;
            min-height: 120px;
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

        /* File Upload */
        .file-upload {
            position: relative;
            border: 2px dashed var(--border-color);
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
        }

        .file-upload:hover {
            border-color: var(--primary-blue);
            background: rgba(37, 99, 235, 0.02);
        }

        .file-upload.dragover {
            border-color: var(--primary-blue);
            background: rgba(37, 99, 235, 0.05);
        }

        .file-upload-icon {
            font-size: 3rem;
            margin-bottom: 16px;
            color: var(--text-secondary);
        }

        .file-upload-text {
            color: var(--text-primary);
            font-weight: 600;
            margin-bottom: 8px;
        }

        .file-upload-subtext {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .file-input {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-preview {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 16px;
            margin-top: 20px;
        }

        .file-preview-item {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
            background: #f8fafc;
            border: 1px solid var(--border-color);
        }

        .file-preview-image {
            width: 100%;
            height: 120px;
            object-fit: cover;
        }

        .file-preview-remove {
            position: absolute;
            top: 8px;
            right: 8px;
            background: var(--error-red);
            color: white;
            border: none;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            transition: all 0.3s;
        }

        .file-preview-remove:hover {
            background: #dc2626;
            transform: scale(1.1);
        }

        /* Checkbox Group */
        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
        }

        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .checkbox-input {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .checkbox-label {
            font-size: 0.95rem;
            color: var(--text-primary);
            cursor: pointer;
        }

        /* Radio Group */
        .radio-group {
            display: flex;
            gap: 20px;
        }

        .radio-item {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .radio-input {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .radio-label {
            font-size: 0.95rem;
            color: var(--text-primary);
            cursor: pointer;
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

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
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
            .form-grid-2,
            .form-grid-3 {
                grid-template-columns: 1fr;
            }

            .form-body {
                padding: 30px 20px;
            }

            .form-actions {
                flex-direction: column;
            }

            .radio-group {
                flex-direction: column;
            }

            .checkbox-group {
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
                <a href="/owner/dashboard" class="btn-header btn-secondary">
                    ← Retour au tableau de bord
                </a>
            </div>
        </div>
    </header>

    <!-- Container -->
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">Ajouter une propriété</h1>
            <p class="page-subtitle">Remplissez les informations pour ajouter une nouvelle propriété à votre portefeuille</p>
        </div>

        <!-- Success Message -->
        <div class="success-message" id="successMessage">
            ✅ Propriété ajoutée avec succès !
        </div>

        <!-- Form Container -->
        <div class="form-container">
            <div class="form-header">
                <h2>Informations de la propriété</h2>
                <p>Tous les champs marqués d'un astérisque sont obligatoires</p>
            </div>

            <form class="form-body" id="propertyForm">
                <!-- Section 1: Informations de base -->
                <div class="form-section">
                    <h3 class="section-title">📋 Informations de base</h3>
                    
                    <div class="form-grid form-grid-2">
                        <div class="form-group">
                            <label class="form-label">
                                Titre de l'annonce <span class="required">*</span>
                            </label>
                            <input type="text" class="form-input" id="title" name="title" required>
                            <div class="form-error" id="titleError">Veuillez entrer un titre</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                Type de propriété <span class="required">*</span>
                            </label>
                            <select class="form-select" id="property_type" name="property_type" required>
                                <option value="">Sélectionner...</option>
                                <option value="apartment">Appartement</option>
                                <option value="house">Maison</option>
                                <option value="villa">Villa</option>
                                <option value="studio">Studio</option>
                                <option value="loft">Loft</option>
                                <option value="commercial">Commercial</option>
                                <option value="land">Terrain</option>
                            </select>
                            <div class="form-error" id="propertyTypeError">Veuillez sélectionner un type</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                Type d'offre <span class="required">*</span>
                            </label>
                            <div class="radio-group">
                                <div class="radio-item">
                                    <input type="radio" id="sale" name="offer_type" value="sale" class="radio-input" required>
                                    <label for="sale" class="radio-label">À vendre</label>
                                </div>
                                <div class="radio-item">
                                    <input type="radio" id="rent" name="offer_type" value="rent" class="radio-input" required>
                                    <label for="rent" class="radio-label">À louer</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                Prix <span class="required">*</span>
                            </label>
                            <input type="number" class="form-input" id="price" name="price" required min="0" step="1000">
                            <div class="form-error" id="priceError">Veuillez entrer un prix valide</div>
                        </div>
                    </div>
                    
                    <div class="form-group full-width">
                        <label class="form-label">
                            Description <span class="required">*</span>
                        </label>
                        <textarea class="form-textarea" id="description" name="description" required placeholder="Décrivez votre propriété en détail..."></textarea>
                        <div class="form-error" id="descriptionError">Veuillez entrer une description</div>
                    </div>
                </div>

                <!-- Section 2: Localisation -->
                <div class="form-section">
                    <h3 class="section-title">📍 Localisation</h3>
                    
                    <div class="form-grid form-grid-2">
                        <div class="form-group">
                            <label class="form-label">
                                Adresse <span class="required">*</span>
                            </label>
                            <input type="text" class="form-input" id="address" name="address" required>
                            <div class="form-error" id="addressError">Veuillez entrer une adresse</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                Ville <span class="required">*</span>
                            </label>
                            <input type="text" class="form-input" id="city" name="city" required>
                            <div class="form-error" id="cityError">Veuillez entrer une ville</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                Région/État <span class="required">*</span>
                            </label>
                            <input type="text" class="form-input" id="region" name="region" required>
                            <div class="form-error" id="regionError">Veuillez entrer une région</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                Code postal
                            </label>
                            <input type="text" class="form-input" id="postal_code" name="postal_code">
                        </div>
                    </div>
                </div>

                <!-- Section 3: Caractéristiques -->
                <div class="form-section">
                    <h3 class="section-title">🏠 Caractéristiques</h3>
                    
                    <div class="form-grid form-grid-3">
                        <div class="form-group">
                            <label class="form-label">
                                Surface (m²) <span class="required">*</span>
                            </label>
                            <input type="number" class="form-input" id="surface" name="surface" required min="0">
                            <div class="form-error" id="surfaceError">Veuillez entrer une surface</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                Nombre de chambres <span class="required">*</span>
                            </label>
                            <input type="number" class="form-input" id="bedrooms" name="bedrooms" required min="0">
                            <div class="form-error" id="bedroomsError">Veuillez entrer le nombre de chambres</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                Nombre de salles de bain <span class="required">*</span>
                            </label>
                            <input type="number" class="form-input" id="bathrooms" name="bathrooms" required min="0">
                            <div class="form-error" id="bathroomsError">Veuillez entrer le nombre de salles de bain</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                Nombre de pièces
                            </label>
                            <input type="number" class="form-input" id="rooms" name="rooms" min="0">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                Étage
                            </label>
                            <input type="number" class="form-input" id="floor" name="floor" min="0">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                Année de construction
                            </label>
                            <input type="number" class="form-input" id="year_built" name="year_built" min="1900" max="2024">
                        </div>
                    </div>
                </div>

                <!-- Section 4: Équipements -->
                <div class="form-section">
                    <h3 class="section-title">🎯 Équipements</h3>
                    
                    <div class="checkbox-group">
                        <div class="checkbox-item">
                            <input type="checkbox" id="parking" name="parking" class="checkbox-input">
                            <label for="parking" class="checkbox-label">Parking</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" id="garage" name="garage" class="checkbox-input">
                            <label for="garage" class="checkbox-label">Garage</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" id="balcony" name="balcony" class="checkbox-input">
                            <label for="balcony" class="checkbox-label">Balcon</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" id="terrace" name="terrace" class="checkbox-input">
                            <label for="terrace" class="checkbox-label">Terrasse</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" id="garden" name="garden" class="checkbox-input">
                            <label for="garden" class="checkbox-label">Jardin</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" id="pool" name="pool" class="checkbox-input">
                            <label for="pool" class="checkbox-label">Piscine</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" id="elevator" name="elevator" class="checkbox-input">
                            <label for="elevator" class="checkbox-label">Ascenseur</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" id="air_conditioning" name="air_conditioning" class="checkbox-input">
                            <label for="air_conditioning" class="checkbox-label">Climatisation</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" id="heating" name="heating" class="checkbox-input">
                            <label for="heating" class="checkbox-label">Chauffage</label>
                        </div>
                        
                        <div class="checkbox-item">
                            <input type="checkbox" id="security" name="security" class="checkbox-input">
                            <label for="security" class="checkbox-label">Sécurité</label>
                        </div>
                    </div>
                </div>

                <!-- Section 5: Photos -->
                <div class="form-section">
                    <h3 class="section-title">📷 Photos</h3>
                    
                    <div class="file-upload" id="fileUpload">
                        <div class="file-upload-icon">📸</div>
                        <div class="file-upload-text">Cliquez pour ajouter des photos</div>
                        <div class="file-upload-subtext">ou glissez-déposez les fichiers ici (PNG, JPG, max 5MB)</div>
                        <input type="file" class="file-input" id="fileInput" multiple accept="image/*">
                    </div>
                    
                    <div class="file-preview" id="filePreview"></div>
                </div>

                <!-- Form Actions -->
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="window.history.back()">
                        Annuler
                    </button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        💾 Enregistrer la propriété
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Form elements
        const form = document.getElementById('propertyForm');
        const submitBtn = document.getElementById('submitBtn');
        const successMessage = document.getElementById('successMessage');
        const fileUpload = document.getElementById('fileUpload');
        const fileInput = document.getElementById('fileInput');
        const filePreview = document.getElementById('filePreview');
        
        let uploadedFiles = [];

        // File upload handling
        fileUpload.addEventListener('click', () => fileInput.click());
        
        fileUpload.addEventListener('dragover', (e) => {
            e.preventDefault();
            fileUpload.classList.add('dragover');
        });
        
        fileUpload.addEventListener('dragleave', () => {
            fileUpload.classList.remove('dragover');
        });
        
        fileUpload.addEventListener('drop', (e) => {
            e.preventDefault();
            fileUpload.classList.remove('dragover');
            handleFiles(e.dataTransfer.files);
        });
        
        fileInput.addEventListener('change', (e) => {
            handleFiles(e.target.files);
        });

        function handleFiles(files) {
            Array.from(files).forEach(file => {
                if (file.type.startsWith('image/') && file.size <= 5 * 1024 * 1024) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const fileId = Date.now() + Math.random();
                        uploadedFiles.push({
                            id: fileId,
                            file: file,
                            url: e.target.result
                        });
                        addFilePreview(fileId, e.target.result);
                    };
                    reader.readAsDataURL(file);
                } else {
                    alert('Veuillez sélectionner uniquement des images (PNG, JPG) de moins de 5MB');
                }
            });
        }

        function addFilePreview(fileId, url) {
            const previewItem = document.createElement('div');
            previewItem.className = 'file-preview-item';
            previewItem.dataset.fileId = fileId;
            
            previewItem.innerHTML = `
                <img src="${url}" alt="Preview" class="file-preview-image">
                <button type="button" class="file-preview-remove" onclick="removeFile(${fileId})">×</button>
            `;
            
            filePreview.appendChild(previewItem);
        }

        function removeFile(fileId) {
            uploadedFiles = uploadedFiles.filter(f => f.id !== fileId);
            const previewItem = document.querySelector(`[data-file-id="${fileId}"]`);
            if (previewItem) {
                previewItem.remove();
            }
        }

        // Form validation
        function validateForm() {
            let isValid = true;
            
            // Validate required fields
            const requiredFields = ['title', 'property_type', 'price', 'description', 'address', 'city', 'region', 'surface', 'bedrooms', 'bathrooms'];
            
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
            
            // Validate offer type
            const offerType = document.querySelector('input[name="offer_type"]:checked');
            if (!offerType) {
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
            
            // Add files
            data.images = uploadedFiles.map(f => f.file);
            
            try {
                // Simulate API call
                const response = await fetch('/api/v1/properties', {
                    method: 'POST',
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
                    
                    // Reset form
                    form.reset();
                    uploadedFiles = [];
                    filePreview.innerHTML = '';
                    
                    // Redirect after 3 seconds
                    setTimeout(() => {
                        window.location.href = '/owner/properties';
                    }, 3000);
                } else {
                    // Show error
                    alert(result.message || 'Erreur lors de l\'ajout de la propriété');
                }
            } catch (error) {
                console.error('Property creation error:', error);
                alert('Erreur de connexion. Veuillez réessayer.');
            } finally {
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.textContent = '💾 Enregistrer la propriété';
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
    </script>
</body>
</html>
