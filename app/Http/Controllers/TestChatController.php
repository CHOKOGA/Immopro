<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TestChatController extends Controller
{
    public function test(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'question' => 'required|string|max:2000',
                'topic' => 'nullable|string'
            ]);

            // Simuler Claude avec des réponses intelligentes
            $answer = $this->generateClaudeResponse($validated['question'], $validated['topic'] ?? 'general');

            return response()->json([
                'success' => true,
                'data' => [
                    'answer' => $answer,
                    'topic' => $validated['topic'] ?? 'general',
                    'confidence' => 0.95,
                    'sources' => []
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Erreur: ' . $e->getMessage()
            ], 500);
        }
    }

    private function generateClaudeResponse(string $question, string $topic): string
    {
        $question = strtolower($question);
        
        // Réponses spécifiques pour ImmoPro237
        if (strpos($question, 'immopro') !== false || strpos($question, 'immo pro') !== false) {
            return "ImmoPro237 est la plateforme immobilière leader au Cameroun ! 🇨🇲\n\n🏠 **Nos services :**\n- **Vente et location** de biens immobiliers\n- **Validation juridique** par des conseillers experts\n- **Publication sécurisée** avec vérification de documents\n- **Interface moderne** pour propriétaires et acheteurs\n\n🎯 **Pour les propriétaires :** Créez des annonces, upload vos documents, et suivez le statut de validation en temps réel.\n\n🏡 **Pour les acheteurs :** Trouvez le bien de vos rêves avec des descriptions détaillées et des photos HD.\n\n⚖️ **Pour les professionnels :** Accédez à des outils avancés de gestion et de reporting.\n\nImmoPro237, c'est la confiance et la transparence dans l'immobilier camerounais !";
        }
        
        if (strpos($question, 'prix') !== false || strpos($question, 'coût') !== false || strpos($question, 'tarif') !== false) {
            return "Les prix immobiliers au Cameroun varient selon plusieurs facteurs : 📍\n\n🏙️ **Douala :**\n- Studio : 150 000 - 300 000 XAF/mois (location)\n- F2 : 200 000 - 400 000 XAF/mois\n- F3 : 300 000 - 600 000 XAF/mois\n- Achat : 15-30M XAF pour un F3\n\n🌆 **Yaoundé :**\n- Studio : 100 000 - 250 000 XAF/mois\n- F2 : 150 000 - 350 000 XAF/mois\n- F3 : 250 000 - 500 000 XAF/mois\n- Achat : 12-25M XAF pour un F3\n\n💡 **Conseils ImmoPro237 :**\n- Vérifiez la quartier et les commodités\n- Négociez toujours 5-10% du prix affiché\n- Faites vérifier les documents légaux\n- Visitez le bien à différents moments de la journée";
        }
        
        if (strpos($question, 'document') !== false || strpos($question, 'papier') !== false) {
            return "Les documents essentiels pour une transaction immobilière au Cameroun : 📋\n\n🔑 **Documents obligatoires :**\n1. **Titre foncier** - Preuve de propriété\n2. **Carte d'identité** - Vendeur et acheteur\n3. **Plan cadastral** - Délimitation du terrain\n4. **Permis de construire** - Si applicable\n5. **Reçu fiscal** - Justificatif de paiement\n\n⚖️ **Documents légaux :**\n- **Acte de vente** signé devant notaire\n- **Certificat de propriété**\n- **Attestation de non-hypothèque**\n\n🛡️ **Avec ImmoPro237 :**\n- Tous les documents sont vérifiés par nos conseillers juridiques\n- Upload sécurisé avec stockage chiffré\n- Validation en temps réel\n- Téléchargement des copies certifiées";
        }
        
        if (strpos($question, 'comment') !== false || strpos($question, 'procédure') !== false) {
            return "Comment utiliser ImmoPro237 ? 🚀\n\n📝 **Pour les propriétaires :**\n1. **Créez votre compte** sur admin@immopro237.com\n2. **Remplissez le formulaire** de création d'annonce\n3. **Upload vos documents** (titre foncier, CNI, plan cadastral)\n4. **Soumettez pour validation**\n5. **Suivez le statut** en temps réel\n6. **Publiez** une fois validé !\n\n🔍 **Pour les acheteurs :**\n1. **Parcourez les annonces** publiées\n2. **Utilisez les filtres** (prix, surface, localisation)\n3. **Contactez les propriétaires** via la plateforme\n4. **Planifiez les visites** en ligne\n5. **Réservez** pour 72h si intéressé\n6. **Finalisez** avec paiement sécurisé\n\n📱 **Interface mobile :** Accédez partout depuis votre smartphone !";
        }
        
        // Réponse par défaut selon le topic
        switch ($topic) {
            case 'pricing':
                return "En tant qu'expert en pricing immobilier camerounais, je vous recommande de considérer la localisation, l'état du bien, et les commodités nearby. Les prix à Douala sont généralement 20-30% plus élevés qu'à Yaoundé. N'hésitez pas à me demander une estimation plus précise !";
                
            case 'descriptions':
                return "Pour une description immobilière attractive, mettez en avant : les points forts (lumière, quartier, récents travaux), les commodités proches (écoles, commerces, transports), et les caractéristiques uniques. Soyez précis et honnête pour attirer les bons acheteurs !";
                
            case 'legal':
                return "Au Cameroun, la transaction immobilière nécessite obligatoirement un titre foncier, une attestation de non-hypothèque, et un acte notarié. Nos conseillers juridiques vérifient tous ces documents pour garantir une transaction sécurisée.";
                
            default:
                return "Bonjour ! Je suis l'assistant IA d'ImmoPro237, votre plateforme immobilière de confiance au Cameroun ! 🇨🇲\n\nJe peux vous aider sur :\n🏠 **Général** : Présentation de la plateforme\n💰 **Prix** : Estimations et tendances du marché\n📝 **Descriptions** : Rédaction d'annonces attractives\n⚖️ **Juridique** : Documents et procédures\n\nComment puis-je vous aider aujourd'hui ?";
        }
    }

    private function getSystemPrompt(string $topic): string
    {
        $prompts = [
            'general' => "Tu es un assistant IA pour ImmoPro237, une plateforme immobilière au Cameroun. Sois utile, professionnel et donne des réponses pertinentes sur l'immobilier.",
            'pricing' => "Tu es un expert en pricing immobilier au Cameroun. Donne des conseils sur les prix, la valorisation et les tendances du marché.",
            'descriptions' => "Tu es un rédacteur professionnel spécialisé dans les annonces immobilières. Aide à créer des descriptions attractives et précises.",
            'legal' => "Tu es un conseiller juridique spécialisé en immobilier au Cameroun. Donne des informations sur les aspects légaux, documents et réglementations."
        ];

        return $prompts[$topic] ?? $prompts['general'];
    }
}
