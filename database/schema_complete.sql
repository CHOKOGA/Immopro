-- =============================================
-- DATABASE SCHEMA - IMMOBILIÈRE ULTRA-PREMIUM
-- Compatible PostgreSQL 14+
-- =============================================

-- Extensions requises
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pgcrypto";
CREATE EXTENSION IF NOT EXISTS "pg_trgm";

-- =============================================
-- TABLES DE BASE
-- =============================================

-- Utilisateurs avec IAM avancé
CREATE TABLE users (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(20) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role user_role NOT NULL DEFAULT 'client',
    kyc_status kyc_status DEFAULT 'pending',
    kyc_verified_at TIMESTAMP,
    kyc_rejection_reason TEXT,
    is_active BOOLEAN DEFAULT true,
    is_verified BOOLEAN DEFAULT false,
    email_verified_at TIMESTAMP,
    phone_verified_at TIMESTAMP,
    two_factor_enabled BOOLEAN DEFAULT false,
    two_factor_secret TEXT,
    two_factor_backup_codes TEXT[],
    last_login_at TIMESTAMP,
    last_login_ip INET,
    failed_login_attempts INTEGER DEFAULT 0,
    locked_until TIMESTAMP,
    avatar_url TEXT,
    bio TEXT,
    company_name VARCHAR(255),
    company_registration VARCHAR(100),
    tax_id VARCHAR(50),
    preferred_language VARCHAR(5) DEFAULT 'fr',
    timezone VARCHAR(50) DEFAULT 'Africa/Douala',
    notification_preferences JSONB DEFAULT '{}',
    privacy_settings JSONB DEFAULT '{}',
    subscription_tier subscription_tier DEFAULT 'free',
    subscription_expires_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP
);

-- Types énumérés
CREATE TYPE user_role AS ENUM ('client', 'owner', 'legal_advisor', 'admin', 'super_admin');
CREATE TYPE kyc_status AS ENUM ('pending', 'submitted', 'under_review', 'verified', 'rejected', 'suspended');
CREATE TYPE subscription_tier AS ENUM ('free', 'basic', 'premium', 'enterprise');

-- Propriétés avec état complexe
CREATE TABLE properties (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    owner_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    property_type property_type NOT NULL,
    transaction_type transaction_type NOT NULL,
    price NUMERIC(15,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'XAF',
    address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    country_code VARCHAR(2) DEFAULT 'CM',
    postal_code VARCHAR(20),
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    surface_area NUMERIC(8,2) NOT NULL,
    land_area NUMERIC(8,2),
    bedrooms INTEGER,
    bathrooms INTEGER,
    parking_spaces INTEGER,
    year_built INTEGER,
    floor_number INTEGER,
    total_floors INTEGER,
    energy_rating VARCHAR(10),
    furnished BOOLEAN DEFAULT false,
    available_from DATE,
    status property_status DEFAULT 'draft',
    legal_status legal_status DEFAULT 'pending',
    is_featured BOOLEAN DEFAULT false,
    is_active BOOLEAN DEFAULT false,
    is_fraudulent BOOLEAN DEFAULT false,
    fraud_reason TEXT,
    fraud_reported_at TIMESTAMP,
    views_count INTEGER DEFAULT 0,
    favorites_count INTEGER DEFAULT 0,
    inquiries_count INTEGER DEFAULT 0,
    seo_title VARCHAR(255),
    seo_description TEXT,
    meta_keywords TEXT[],
    admin_notes TEXT,
    published_at TIMESTAMP,
    expires_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP
);

CREATE TYPE property_type AS ENUM ('apartment', 'house', 'studio', 'loft', 'villa', 'penthouse', 'townhouse', 'commercial', 'land', 'garage', 'other');
CREATE TYPE transaction_type AS ENUM ('sale', 'rent', 'sale_rent');
CREATE TYPE property_status AS ENUM ('draft', 'pending_review', 'under_analysis', 'legally_compliant', 'published', 'reserved', 'under_contract', 'sold', 'rented', 'archived');
CREATE TYPE legal_status AS ENUM ('pending', 'under_review', 'approved', 'rejected', 'suspended');

-- Documents légaux avec versioning
CREATE TABLE legal_documents (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    property_id UUID NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
    owner_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    document_type legal_document_type NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    file_url TEXT NOT NULL,
    file_hash VARCHAR(64) NOT NULL,
    file_size INTEGER NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    status document_status DEFAULT 'pending',
    priority document_priority DEFAULT 'medium',
    legal_review_status legal_review_status DEFAULT 'pending',
    legal_reviewer_id UUID REFERENCES users(id),
    legal_notes TEXT,
    rejection_reason TEXT,
    additional_requirements JSONB DEFAULT '[]',
    additional_deadline TIMESTAMP,
    watermark_url TEXT,
    is_public BOOLEAN DEFAULT false,
    expires_at TIMESTAMP,
    version INTEGER DEFAULT 1,
    parent_document_id UUID REFERENCES legal_documents(id),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP
);

CREATE TYPE legal_document_type AS ENUM ('title_deed', 'property_deed', 'id_card', 'passport', 'company_registration', 'tax_clearance', 'building_permit', 'insurance', 'other');
CREATE TYPE document_status AS ENUM ('pending', 'under_review', 'approved', 'rejected', 'expired', 'superseded');
CREATE TYPE document_priority AS ENUM ('low', 'medium', 'high', 'critical');
CREATE TYPE legal_review_status AS ENUM ('pending', 'in_review', 'approved', 'rejected', 'needs_more_info');

-- Réservations avec minuteur
CREATE TABLE reservations (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    property_id UUID NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    status reservation_status DEFAULT 'active',
    reservation_fee NUMERIC(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'XAF',
    payment_status payment_status DEFAULT 'pending',
    payment_method payment_method,
    transaction_id VARCHAR(255),
    expires_at TIMESTAMP NOT NULL,
    message TEXT,
    rejection_reason TEXT,
    auto_cancelled_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP
);

CREATE TYPE reservation_status AS ENUM ('active', 'accepted', 'rejected', 'cancelled', 'expired', 'completed');
CREATE TYPE payment_status AS ENUM ('pending', 'processing', 'completed', 'failed', 'cancelled', 'refunded');
CREATE TYPE payment_method AS ENUM ('mtn_mobile_money', 'orange_money', 'bank_transfer', 'credit_card', 'crypto');

-- Visites avec planning
CREATE TABLE visits (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    reservation_id UUID NOT NULL REFERENCES reservations(id) ON DELETE CASCADE,
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    owner_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    visit_date DATE NOT NULL,
    visit_time TIME NOT NULL,
    duration_minutes INTEGER DEFAULT 30,
    status visit_status DEFAULT 'scheduled',
    message TEXT,
    owner_message TEXT,
    proposed_date DATE,
    proposed_time TIME,
    rejection_reason TEXT,
    feedback_rating INTEGER CHECK (feedback_rating >= 1 AND feedback_rating <= 5),
    feedback_comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP
);

CREATE TYPE visit_status AS ENUM ('scheduled', 'confirmed', 'rejected', 'completed', 'cancelled', 'no_show');

-- Paiements avec suivi complet
CREATE TABLE payments (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    property_id UUID REFERENCES properties(id) ON DELETE SET NULL,
    reservation_id UUID REFERENCES reservations(id) ON DELETE SET NULL,
    amount NUMERIC(15,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'XAF',
    payment_type payment_type NOT NULL,
    payment_method payment_method NOT NULL,
    status payment_status DEFAULT 'pending',
    transaction_id VARCHAR(255) UNIQUE,
    external_transaction_id VARCHAR(255),
    processor_response JSONB,
    receipt_url TEXT,
    receipt_number VARCHAR(100),
    refunded_amount NUMERIC(15,2) DEFAULT 0,
    refund_reason TEXT,
    commission_amount NUMERIC(10,2),
    commission_rate NUMERIC(5,4),
    processed_at TIMESTAMP,
    completed_at TIMESTAMP,
    failed_at TIMESTAMP,
    refunded_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP
);

CREATE TYPE payment_type AS ENUM ('reservation_fee', 'rent_payment', 'sale_payment', 'deposit', 'commission', 'service_fee');

-- Contrats avec signatures
CREATE TABLE contracts (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    property_id UUID NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
    owner_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    client_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    contract_type contract_type NOT NULL,
    status contract_status DEFAULT 'draft',
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    terms JSONB DEFAULT '{}',
    signature_owner_url TEXT,
    signature_client_url TEXT,
    signed_by_owner_at TIMESTAMP,
    signed_by_client_at TIMESTAMP,
    effective_date DATE,
    expiry_date DATE,
    monthly_rent NUMERIC(10,2),
    security_deposit NUMERIC(10,2),
    created_by UUID REFERENCES users(id),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP
);

CREATE TYPE contract_type AS ENUM ('rental_agreement', 'sale_agreement', 'reservation_agreement', 'mandate_agreement');
CREATE TYPE contract_status AS ENUM ('draft', 'pending_signature', 'signed', 'active', 'expired', 'terminated', 'cancelled');

-- Messages et messagerie
CREATE TABLE messages (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    sender_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    receiver_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    property_id UUID REFERENCES properties(id) ON DELETE SET NULL,
    reservation_id UUID REFERENCES reservations(id) ON DELETE SET NULL,
    content TEXT NOT NULL,
    message_type message_type DEFAULT 'text',
    status message_status DEFAULT 'sent',
    read_at TIMESTAMP,
    parent_message_id UUID REFERENCES messages(id),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP
);

CREATE TYPE message_type AS ENUM ('text', 'image', 'document', 'system', 'notification');
CREATE TYPE message_status AS ENUM ('sent', 'delivered', 'read', 'failed', 'deleted');

-- Notifications intelligentes
CREATE TABLE notifications (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    type notification_type NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    data JSONB DEFAULT '{}',
    channels notification_channels[] DEFAULT ARRAY['database'],
    status notification_status DEFAULT 'pending',
    read_at TIMESTAMP,
    sent_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TYPE notification_type AS ENUM ('reservation_created', 'reservation_accepted', 'reservation_rejected', 'visit_scheduled', 'payment_received', 'contract_signed', 'document_approved', 'document_rejected', 'system_alert', 'marketing');
CREATE TYPE notification_channels AS ENUM ('database', 'email', 'sms', 'push', 'webhook');
CREATE TYPE notification_status AS ENUM ('pending', 'sent', 'delivered', 'read', 'failed');

-- Favoris et alertes
CREATE TABLE favorites (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    property_id UUID NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(user_id, property_id)
);

CREATE TABLE saved_searches (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    criteria JSONB NOT NULL,
    is_active BOOLEAN DEFAULT true,
    notification_enabled BOOLEAN DEFAULT false,
    last_run_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP
);

-- Reviews et notations
CREATE TABLE reviews (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    property_id UUID NOT NULL REFERENCES properties(id) ON DELETE CASCADE,
    reviewer_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    rating INTEGER NOT NULL CHECK (rating >= 1 AND rating <= 5),
    title VARCHAR(255),
    content TEXT,
    status review_status DEFAULT 'published',
    helpful_count INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP,
    UNIQUE(property_id, reviewer_id)
);

CREATE TYPE review_status AS ENUM ('pending', 'published', 'hidden', 'flagged');

-- Audit logs et traçabilité
CREATE TABLE audit_logs (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID REFERENCES users(id),
    action VARCHAR(100) NOT NULL,
    resource_type VARCHAR(100) NOT NULL,
    resource_id UUID,
    old_values JSONB,
    new_values JSONB,
    ip_address INET,
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Configuration et paramètres
CREATE TABLE system_settings (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    key VARCHAR(255) UNIQUE NOT NULL,
    value JSONB NOT NULL,
    description TEXT,
    is_public BOOLEAN DEFAULT false,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Abonnements et facturation
CREATE TABLE subscriptions (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    tier subscription_tier NOT NULL,
    status subscription_status DEFAULT 'active',
    price NUMERIC(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'XAF',
    billing_cycle billing_cycle NOT NULL,
    starts_at TIMESTAMP NOT NULL,
    ends_at TIMESTAMP NOT NULL,
    auto_renew BOOLEAN DEFAULT true,
    cancelled_at TIMESTAMP,
    payment_method_id UUID REFERENCES payments(id),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TYPE subscription_status AS ENUM ('active', 'expired', 'cancelled', 'suspended', 'trial');
CREATE TYPE billing_cycle AS ENUM ('monthly', 'quarterly', 'yearly');

-- =============================================
-- INDEXES OPTIMISÉS
-- =============================================

-- Index utilisateurs
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_kyc_status ON users(kyc_status);
CREATE INDEX idx_users_is_active ON users(is_active);
CREATE INDEX idx_users_created_at ON users(created_at);

-- Index propriétés
CREATE INDEX idx_properties_owner_id ON properties(owner_id);
CREATE INDEX idx_properties_status ON properties(status);
CREATE INDEX idx_properties_legal_status ON properties(legal_status);
CREATE INDEX idx_properties_city ON properties(city);
CREATE INDEX idx_properties_price ON properties(price);
CREATE INDEX idx_properties_type ON properties(property_type);
CREATE INDEX idx_properties_available ON properties(is_active, is_available);
CREATE INDEX idx_properties_location ON properties(latitude, longitude);
CREATE INDEX idx_properties_created_at ON properties(created_at);

-- Index documents
CREATE INDEX idx_legal_documents_property_id ON legal_documents(property_id);
CREATE INDEX idx_legal_documents_status ON legal_documents(status);
CREATE INDEX idx_legal_documents_type ON legal_documents(document_type);
CREATE INDEX idx_legal_documents_priority ON legal_documents(priority);
CREATE INDEX idx_legal_documents_reviewer ON legal_documents(legal_reviewer_id);

-- Index réservations
CREATE INDEX idx_reservations_property_id ON reservations(property_id);
CREATE INDEX idx_reservations_user_id ON reservations(user_id);
CREATE INDEX idx_reservations_status ON reservations(status);
CREATE INDEX idx_reservations_expires ON reservations(expires_at);

-- Index paiements
CREATE INDEX idx_payments_user_id ON payments(user_id);
CREATE INDEX idx_payments_status ON payments(status);
CREATE INDEX idx_payments_type ON payments(payment_type);
CREATE INDEX idx_payments_transaction_id ON payments(transaction_id);

-- Index visites
CREATE INDEX idx_visits_reservation_id ON visits(reservation_id);
CREATE INDEX idx_visits_date ON visits(visit_date);
CREATE INDEX idx_visits_status ON visits(status);

-- Full-text search
CREATE INDEX idx_properties_search ON properties USING gin(to_tsvector('french', title || ' ' || description));
CREATE INDEX idx_properties_city_search ON properties USING gin(city gin_trgm_ops);

-- =============================================
-- TRIGGERS ET CONTRAINTES
-- =============================================

-- Mise à jour automatique des timestamps
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Application aux tables pertinentes
CREATE TRIGGER update_users_updated_at BEFORE UPDATE ON users FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_properties_updated_at BEFORE UPDATE ON properties FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_legal_documents_updated_at BEFORE UPDATE ON legal_documents FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_reservations_updated_at BEFORE UPDATE ON reservations FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_visits_updated_at BEFORE UPDATE ON visits FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_payments_updated_at BEFORE UPDATE ON payments FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_contracts_updated_at BEFORE UPDATE ON contracts FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_messages_updated_at BEFORE UPDATE ON messages FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER update_notifications_updated_at BEFORE UPDATE ON notifications FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Contrainte de vérification des réservations concurrentes
CREATE OR REPLACE FUNCTION check_property_availability()
RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        -- Vérifier si la propriété est déjà réservée
        IF EXISTS (
            SELECT 1 FROM reservations 
            WHERE property_id = NEW.property_id 
            AND status IN ('active', 'accepted')
            AND (expires_at > CURRENT_TIMESTAMP OR status = 'accepted')
        ) THEN
            RAISE EXCEPTION 'La propriété est déjà réservée';
        END IF;
    END IF;
    RETURN NEW;
END;
$$ language 'plpgsql';

CREATE TRIGGER check_property_availability_trigger 
    BEFORE INSERT ON reservations 
    FOR EACH ROW EXECUTE FUNCTION check_property_availability();

-- =============================================
-- VUES OPTIMISÉES
-- =============================================

-- Vue des statistiques propriétaires
CREATE VIEW owner_stats AS
SELECT 
    p.owner_id,
    COUNT(*) as total_properties,
    COUNT(CASE WHEN p.status = 'published' THEN 1 END) as published_properties,
    COUNT(CASE WHEN p.is_active = true THEN 1 END) as active_properties,
    AVG(p.price) as avg_price,
    SUM(p.price) as total_value,
    COUNT(CASE WHEN r.status = 'active' THEN 1 END) as active_reservations,
    COUNT(CASE WHEN r.status = 'accepted' THEN 1 END) as accepted_reservations,
    COALESCE(SUM(pay.amount), 0) as total_revenue
FROM properties p
LEFT JOIN reservations r ON p.id = r.property_id AND r.status IN ('active', 'accepted')
LEFT JOIN payments pay ON r.id = pay.reservation_id AND pay.status = 'completed'
GROUP BY p.owner_id;

-- Vue des statistiques globales
CREATE VIEW global_stats AS
SELECT 
    (SELECT COUNT(*) FROM users WHERE is_active = true) as active_users,
    (SELECT COUNT(*) FROM users WHERE role = 'client') as total_clients,
    (SELECT COUNT(*) FROM users WHERE role = 'owner') as total_owners,
    (SELECT COUNT(*) FROM properties WHERE status = 'published') as published_properties,
    (SELECT COUNT(*) FROM properties WHERE is_active = true) as active_properties,
    (SELECT COUNT(*) FROM reservations WHERE status = 'active') as active_reservations,
    (SELECT COUNT(*) FROM payments WHERE status = 'completed') as completed_payments,
    (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'completed') as total_revenue,
    (SELECT COUNT(*) FROM legal_documents WHERE status = 'pending') as pending_documents;

-- =============================================
-- DONNÉES INITIALES
-- =============================================

-- Paramètres système par défaut
INSERT INTO system_settings (key, value, description, is_public) VALUES
('reservation_duration_hours', '72', 'Durée de réservation en heures', false),
('legal_review_deadline_hours', '24', 'Délai de revue légale en heures', false),
('commission_rate', '0.05', 'Taux de commission par défaut', false),
('max_properties_free_tier', '3', 'Nombre max de biens pour le tier gratuit', false),
('enable_ai_analysis', 'false', 'Activer l''analyse IA des documents', false),
('maintenance_mode', 'false', 'Mode maintenance', true),
('platform_name', 'ImmoPro', 'Nom de la plateforme', true),
('platform_version', '1.0.0', 'Version de la plateforme', true);

-- Créer admin par défaut
INSERT INTO users (id, first_name, last_name, email, password_hash, role, kyc_status, is_active, is_verified, email_verified_at)
VALUES (
    uuid_generate_v4(),
    'Super',
    'Admin',
    'admin@immopro.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: password
    'super_admin',
    'verified',
    true,
    true,
    CURRENT_TIMESTAMP
);
