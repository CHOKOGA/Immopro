import { Head, usePage, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Home, Upload, FileText, Save, Send } from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import routes from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Tableau de bord',
        href: routes.owner?.dashboard || '/owner/dashboard',
    },
    {
        title: 'Créer une annonce',
        href: '/properties/create',
    },
];

interface PropertyData {
    title: string;
    description: string;
    listing_type: 'sale' | 'rent';
    category: string;
    surface_area: number;
    rooms: number;
    bedrooms: number;
    bathrooms: number;
    floor_number: number;
    total_floors: number;
    address: string;
    city: string;
    district: string;
    price: number;
    amenities: string[];
    features: string;
    status: 'draft' | 'pending_validation' | 'validated' | 'published' | 'reserved' | 'sold';
}

export default function CreateProperty() {
    const { auth } = usePage().props;
    
    const [step, setStep] = useState(1);
    const [uploadedFiles, setUploadedFiles] = useState<File[]>([]);
    const [isSubmitting, setIsSubmitting] = useState(false);
    
    const { data, setData, post, processing, errors } = useForm<PropertyData>({
        title: '',
        description: '',
        listing_type: 'sale',
        category: 'apartment',
        surface_area: 0,
        rooms: 0,
        bedrooms: 0,
        bathrooms: 0,
        floor_number: 0,
        total_floors: 0,
        address: '',
        city: '',
        district: '',
        price: 0,
        amenities: [],
        features: '',
        status: 'draft'
    });

    const handleFileUpload = (e: React.ChangeEvent<HTMLInputElement>) => {
        const files = Array.from(e.target.files || []);
        setUploadedFiles(prev => [...prev, ...files]);
    };

    const removeFile = (index: number) => {
        setUploadedFiles(prev => prev.filter((_, i) => i !== index));
    };

    const submitAsDraft = () => {
        setData('status', 'draft');
        post('/properties', {
            onSuccess: () => {
                // Rediriger vers le tableau de bord
                window.location.href = routes.owner?.dashboard || '/owner/dashboard';
            }
        });
    };

    const submitForValidation = () => {
        setData('status', 'pending_validation');
        setIsSubmitting(true);
        
        post('/properties', {
            onSuccess: () => {
                setIsSubmitting(false);
                // Rediriger vers le tableau de bord avec message de succès
                window.location.href = routes.owner?.dashboard || '/owner/dashboard';
            },
            onError: () => {
                setIsSubmitting(false);
            }
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Créer une annonce - ImmoPro237" />
            
            <div className="max-w-4xl mx-auto p-6 space-y-6">
                {/* Header */}
                <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                    <div className="flex items-center gap-3">
                        <div className="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                            <Home className="w-6 h-6 text-blue-600" />
                        </div>
                        <div>
                            <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Créer une annonce</h1>
                            <p className="text-gray-600 dark:text-gray-400">Publiez votre bien immobilier</p>
                        </div>
                    </div>
                </div>

                {/* Progress Bar */}
                <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                    <div className="flex items-center justify-between mb-4">
                        <div className="flex items-center gap-2">
                            <div className={`w-8 h-8 rounded-full flex items-center justify-center text-sm font-medium ${
                                step >= 1 ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-600'
                            }`}>
                                1
                            </div>
                            <span className="text-sm font-medium">Informations de base</span>
                        </div>
                        <div className="flex items-center gap-2">
                            <div className={`w-8 h-8 rounded-full flex items-center justify-center text-sm font-medium ${
                                step >= 2 ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-600'
                            }`}>
                                2
                            </div>
                            <span className="text-sm font-medium">Documents</span>
                        </div>
                        <div className="flex items-center gap-2">
                            <div className={`w-8 h-8 rounded-full flex items-center justify-center text-sm font-medium ${
                                step >= 3 ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-600'
                            }`}>
                                3
                            </div>
                            <span className="text-sm font-medium">Validation</span>
                        </div>
                    </div>
                    <div className="w-full bg-gray-200 rounded-full h-2">
                        <div 
                            className="bg-blue-600 h-2 rounded-full transition-all duration-300"
                            style={{ width: `${(step / 3) * 100}%` }}
                        />
                    </div>
                </div>

                {/* Step 1: Basic Information */}
                {step === 1 && (
                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <h2 className="text-xl font-semibold text-gray-900 dark:text-white mb-6">Informations de base</h2>
                        
                        <div className="grid gap-6 md:grid-cols-2">
                            {/* Title */}
                            <div className="md:col-span-2">
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Titre de l'annonce *
                                </label>
                                <input
                                    type="text"
                                    value={data.title}
                                    onChange={(e) => setData('title', e.target.value)}
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                    placeholder="Ex: Bel appartement F3 centre-ville"
                                />
                                {errors.title && <p className="text-red-500 text-sm mt-1">{errors.title}</p>}
                            </div>

                            {/* Description */}
                            <div className="md:col-span-2">
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Description *
                                </label>
                                <textarea
                                    value={data.description}
                                    onChange={(e) => setData('description', e.target.value)}
                                    rows={4}
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                    placeholder="Décrivez votre bien en détail..."
                                />
                                {errors.description && <p className="text-red-500 text-sm mt-1">{errors.description}</p>}
                            </div>

                            {/* Listing Type */}
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Type d'annonce *
                                </label>
                                <select
                                    value={data.listing_type}
                                    onChange={(e) => setData('listing_type', e.target.value as 'sale' | 'rent')}
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                >
                                    <option value="sale">Vente</option>
                                    <option value="rent">Location</option>
                                </select>
                            </div>

                            {/* Category */}
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Catégorie *
                                </label>
                                <select
                                    value={data.category}
                                    onChange={(e) => setData('category', e.target.value)}
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                >
                                    <option value="apartment">Appartement</option>
                                    <option value="house">Maison</option>
                                    <option value="villa">Villa</option>
                                    <option value="studio">Studio</option>
                                    <option value="commercial">Commercial</option>
                                    <option value="land">Terrain</option>
                                </select>
                            </div>

                            {/* Surface */}
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Surface (m²) *
                                </label>
                                <input
                                    type="number"
                                    value={data.surface_area}
                                    onChange={(e) => setData('surface_area', parseInt(e.target.value) || 0)}
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                    placeholder="120"
                                />
                            </div>

                            {/* Rooms */}
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Nombre de pièces *
                                </label>
                                <input
                                    type="number"
                                    value={data.rooms}
                                    onChange={(e) => setData('rooms', parseInt(e.target.value) || 0)}
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                    placeholder="3"
                                />
                            </div>

                            {/* Bedrooms */}
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Nombre de chambres *
                                </label>
                                <input
                                    type="number"
                                    value={data.bedrooms}
                                    onChange={(e) => setData('bedrooms', parseInt(e.target.value) || 0)}
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                    placeholder="2"
                                />
                            </div>

                            {/* Bathrooms */}
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Nombre de salles de bain *
                                </label>
                                <input
                                    type="number"
                                    value={data.bathrooms}
                                    onChange={(e) => setData('bathrooms', parseInt(e.target.value) || 0)}
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                    placeholder="1"
                                />
                            </div>

                            {/* Address */}
                            <div className="md:col-span-2">
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Adresse *
                                </label>
                                <input
                                    type="text"
                                    value={data.address}
                                    onChange={(e) => setData('address', e.target.value)}
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                    placeholder="123 Rue Principale"
                                />
                            </div>

                            {/* City */}
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Ville *
                                </label>
                                <input
                                    type="text"
                                    value={data.city}
                                    onChange={(e) => setData('city', e.target.value)}
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                    placeholder="Douala"
                                />
                            </div>

                            {/* District */}
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Quartier *
                                </label>
                                <input
                                    type="text"
                                    value={data.district}
                                    onChange={(e) => setData('district', e.target.value)}
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                    placeholder="Bonanjo"
                                />
                            </div>

                            {/* Price */}
                            <div className="md:col-span-2">
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Prix (XAF) *
                                </label>
                                <input
                                    type="number"
                                    value={data.price}
                                    onChange={(e) => setData('price', parseInt(e.target.value) || 0)}
                                    className="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white"
                                    placeholder="25000000"
                                />
                            </div>
                        </div>

                        <div className="flex justify-end gap-3 mt-6">
                            <button
                                onClick={() => setStep(2)}
                                className="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
                            >
                                Suivant →
                            </button>
                        </div>
                    </div>
                )}

                {/* Step 2: Documents */}
                {step === 2 && (
                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <h2 className="text-xl font-semibold text-gray-900 dark:text-white mb-6">Documents requis</h2>
                        
                        <div className="space-y-4">
                            <div className="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                                <h3 className="font-medium text-blue-900 dark:text-blue-100 mb-2">Documents obligatoires</h3>
                                <ul className="text-sm text-blue-800 dark:text-blue-200 space-y-1">
                                    <li>• Titre foncier (format PDF ou JPG)</li>
                                    <li>• Carte d'identité (format PDF ou JPG)</li>
                                    <li>• Plan cadastral (format PDF ou JPG)</li>
                                </ul>
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Télécharger les documents
                                </label>
                                <div className="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-6 text-center">
                                    <Upload className="w-12 h-12 text-gray-400 mx-auto mb-4" />
                                    <p className="text-gray-600 dark:text-gray-400 mb-2">
                                        Glissez les fichiers ici ou cliquez pour sélectionner
                                    </p>
                                    <p className="text-sm text-gray-500 dark:text-gray-500">
                                        PDF, JPG, PNG (max. 10MB par fichier)
                                    </p>
                                    <input
                                        type="file"
                                        multiple
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        onChange={handleFileUpload}
                                        className="hidden"
                                        id="file-upload"
                                    />
                                    <label
                                        htmlFor="file-upload"
                                        className="inline-block px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 cursor-pointer transition-colors"
                                    >
                                        Sélectionner des fichiers
                                    </label>
                                </div>
                            </div>

                            {/* Uploaded Files */}
                            {uploadedFiles.length > 0 && (
                                <div className="space-y-2">
                                    <h4 className="font-medium text-gray-900 dark:text-white">Fichiers uploadés</h4>
                                    {uploadedFiles.map((file, index) => (
                                        <div key={index} className="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                            <div className="flex items-center gap-3">
                                                <FileText className="w-5 h-5 text-gray-500" />
                                                <div>
                                                    <p className="font-medium text-gray-900 dark:text-white">{file.name}</p>
                                                    <p className="text-sm text-gray-500">{(file.size / 1024 / 1024).toFixed(2)} MB</p>
                                                </div>
                                            </div>
                                            <button
                                                onClick={() => removeFile(index)}
                                                className="text-red-500 hover:text-red-700"
                                            >
                                                Supprimer
                                            </button>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>

                        <div className="flex justify-between gap-3 mt-6">
                            <button
                                onClick={() => setStep(1)}
                                className="px-6 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                            >
                                ← Précédent
                            </button>
                            <button
                                onClick={() => setStep(3)}
                                className="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors"
                            >
                                Suivant →
                            </button>
                        </div>
                    </div>
                )}

                {/* Step 3: Validation */}
                {step === 3 && (
                    <div className="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-lg border border-gray-200 dark:border-gray-700">
                        <h2 className="text-xl font-semibold text-gray-900 dark:text-white mb-6">Validation et soumission</h2>
                        
                        <div className="space-y-6">
                            {/* Summary */}
                            <div className="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                                <h3 className="font-medium text-gray-900 dark:text-white mb-4">Résumé de l'annonce</h3>
                                <div className="grid gap-4 md:grid-cols-2">
                                    <div>
                                        <p className="text-sm text-gray-600 dark:text-gray-400">Titre</p>
                                        <p className="font-medium text-gray-900 dark:text-white">{data.title || 'Non défini'}</p>
                                    </div>
                                    <div>
                                        <p className="text-sm text-gray-600 dark:text-gray-400">Type</p>
                                        <p className="font-medium text-gray-900 dark:text-white">
                                            {data.listing_type === 'sale' ? 'Vente' : 'Location'}
                                        </p>
                                    </div>
                                    <div>
                                        <p className="text-sm text-gray-600 dark:text-gray-400">Surface</p>
                                        <p className="font-medium text-gray-900 dark:text-white">{data.surface_area} m²</p>
                                    </div>
                                    <div>
                                        <p className="text-sm text-gray-600 dark:text-gray-400">Prix</p>
                                        <p className="font-medium text-gray-900 dark:text-white">
                                            {data.price ? data.price.toLocaleString() : '0'} XAF
                                        </p>
                                    </div>
                                    <div className="md:col-span-2">
                                        <p className="text-sm text-gray-600 dark:text-gray-400">Localisation</p>
                                        <p className="font-medium text-gray-900 dark:text-white">
                                            {data.address}, {data.district}, {data.city}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {/* Documents */}
                            <div className="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                                <h3 className="font-medium text-gray-900 dark:text-white mb-2">Documents</h3>
                                {uploadedFiles.length > 0 ? (
                                    <p className="text-sm text-gray-600 dark:text-gray-400">
                                        {uploadedFiles.length} fichier(s) uploadé(s)
                                    </p>
                                ) : (
                                    <p className="text-sm text-red-600 dark:text-red-400">
                                        Aucun document uploadé
                                    </p>
                                )}
                            </div>

                            {/* Warning */}
                            <div className="bg-yellow-50 dark:bg-yellow-900/20 p-4 rounded-lg">
                                <h3 className="font-medium text-yellow-900 dark:text-yellow-100 mb-2">Important</h3>
                                <p className="text-sm text-yellow-800 dark:text-yellow-200">
                                    Une fois soumise pour validation, votre annonce sera examinée par notre conseiller juridique
                                    puis par l'administrateur avant d'être publiée.
                                </p>
                            </div>
                        </div>

                        <div className="flex justify-between gap-3 mt-6">
                            <button
                                onClick={() => setStep(2)}
                                className="px-6 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                            >
                                ← Précédent
                            </button>
                            <div className="flex gap-3">
                                <button
                                    onClick={submitAsDraft}
                                    disabled={processing}
                                    className="px-6 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors disabled:opacity-50"
                                >
                                    <Save className="w-4 h-4 inline mr-2" />
                                    Sauvegarder en brouillon
                                </button>
                                <button
                                    onClick={submitForValidation}
                                    disabled={processing || isSubmitting || uploadedFiles.length === 0}
                                    className="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    <Send className="w-4 h-4 inline mr-2" />
                                    Soumettre pour validation
                                </button>
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
