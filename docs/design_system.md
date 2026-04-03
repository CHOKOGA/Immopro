# 🎨 UI/UX DESIGN SYSTEM - IMMOBILIÈRE ULTRA-PREMIUM

## 🎯 DESIGN PHILOSOPHY

**"Real Estate, Reimagined"** - Une expérience qui transforme la complexité immobilière en simplicité intuitive, avec une esthétique moderne, professionnelle et digne de confiance.

---

## 🎨 DESIGN PRINCIPLES

### **1. Trust & Professionalism**
- **Design épuré** : Minimaliste mais informatif
- **Typographie hiérarchisée** : Information claire et lisible
- **Couleurs professionnelles** : Palette inspirée de l'immobilier premium
- **Micro-interactions** : Feedback visuel rassurant

### **2. Accessibility First**
- **WCAG 2.1 AA** : Conformité accessibilité
- **Responsive universel** : Mobile → Desktop → Tablette
- **Contrast optimisé** : Lisibilité parfaite
- **Navigation clavier** : 100% accessible

### **3. Performance & Speed**
- **Lazy loading** : Optimisation des ressources
- **Skeleton screens** : Perception de rapidité
- **Progressive enhancement** : Fonctionnel même avec JS désactivé
- **PWA ready** : Expérience native

---

## 🎨 COLOR SYSTEM

### **Primary Palette**
```css
:root {
  /* Brand Colors - Professional Real Estate */
  --primary-50: #eff6ff;
  --primary-100: #dbeafe;
  --primary-200: #bfdbfe;
  --primary-300: #93c5fd;
  --primary-400: #60a5fa;
  --primary-500: #3b82f6;  /* Main Brand Blue */
  --primary-600: #2563eb;
  --primary-700: #1d4ed8;
  --primary-800: #1e40af;
  --primary-900: #1e3a8a;
  --primary-950: #172554;

  /* Secondary - Trust & Success */
  --secondary-50: #f0fdf4;
  --secondary-100: #dcfce7;
  --secondary-200: #bbf7d0;
  --secondary-300: #86efac;
  --secondary-400: #4ade80;
  --secondary-500: #22c55e;  /* Success Green */
  --secondary-600: #16a34a;
  --secondary-700: #15803d;
  --secondary-800: #166534;
  --secondary-900: #14532d;
  --secondary-950: #052e16;

  /* Accent - Premium & Luxury */
  --accent-50: #fdf4ff;
  --accent-100: #fae8ff;
  --accent-200: #f5d0fe;
  --accent-300: #f0abfc;
  --accent-400: #e879f9;
  --accent-500: #d946ef;  /* Luxury Purple */
  --accent-600: #c026d3;
  --accent-700: #a21caf;
  --accent-800: #86198f;
  --accent-900: #701a75;
  --accent-950: #4a044e;

  /* Role-based Colors */
  --client-blue: #3b82f6;      /* Trust, Reliability */
  --owner-purple: #d946ef;     /* Premium, Professional */
  --admin-red: #ef4444;        /* Authority, Control */
  --legal-amber: #f59e0b;      /* Warning, Attention */
}
```

### **Semantic Colors**
```css
:root {
  /* Status Colors */
  --success: #22c55e;
  --warning: #f59e0b;
  --error: #ef4444;
  --info: #3b82f6;

  /* Neutral Grays */
  --gray-50: #f9fafb;
  --gray-100: #f3f4f6;
  --gray-200: #e5e7eb;
  --gray-300: #d1d5db;
  --gray-400: #9ca3af;
  --gray-500: #6b7280;
  --gray-600: #4b5563;
  --gray-700: #374151;
  --gray-800: #1f2937;
  --gray-900: #111827;

  /* Dark Mode */
  --dark-bg: #0f172a;
  --dark-surface: #1e293b;
  --dark-border: #334155;
  --dark-text: #f1f5f9;
  --dark-text-secondary: #94a3b8;
}
```

---

## 🎨 TYPOGRAPHY SYSTEM

### **Font Stack**
```css
:root {
  /* Primary - Modern & Professional */
  --font-primary: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  
  /* Display - Headings & Impact */
  --font-display: 'Space Grotesk', -apple-system, BlinkMacSystemFont, sans-serif;
  
  /* Monospace - Code & Data */
  --font-mono: 'JetBrains Mono', 'Fira Code', Consolas, monospace;
}
```

### **Type Scale**
```css
:root {
  /* Fluid Typography */
  --text-xs: clamp(0.75rem, 0.75rem + 0vw, 0.75rem);    /* 12px */
  --text-sm: clamp(0.875rem, 0.875rem + 0vw, 0.875rem);  /* 14px */
  --text-base: clamp(1rem, 1rem + 0vw, 1rem);            /* 16px */
  --text-lg: clamp(1.125rem, 1.125rem + 0vw, 1.125rem);  /* 18px */
  --text-xl: clamp(1.25rem, 1.25rem + 0vw, 1.25rem);    /* 20px */
  --text-2xl: clamp(1.5rem, 1.5rem + 0vw, 1.5rem);      /* 24px */
  --text-3xl: clamp(1.875rem, 1.875rem + 0vw, 1.875rem);  /* 30px */
  --text-4xl: clamp(2.25rem, 2.25rem + 0vw, 2.25rem);    /* 36px */
  --text-5xl: clamp(3rem, 3rem + 0vw, 3rem);            /* 48px */
  --text-6xl: clamp(3.75rem, 3.75rem + 0vw, 3.75rem);    /* 60px */

  /* Line Heights */
  --leading-tight: 1.25;
  --leading-normal: 1.5;
  --leading-relaxed: 1.75;

  /* Font Weights */
  --font-light: 300;
  --font-normal: 400;
  --font-medium: 500;
  --font-semibold: 600;
  --font-bold: 700;
  --font-extrabold: 800;
}
```

---

## 🎨 COMPONENT LIBRARY

### **1. Button System**
```typescript
// Button Variants
interface ButtonProps {
  variant: 'primary' | 'secondary' | 'outline' | 'ghost' | 'link';
  size: 'xs' | 'sm' | 'md' | 'lg' | 'xl';
  state: 'default' | 'hover' | 'active' | 'disabled' | 'loading';
  fullWidth?: boolean;
  leftIcon?: React.ReactNode;
  rightIcon?: React.ReactNode;
  children: React.ReactNode;
}

// Usage Examples
<Button variant="primary" size="lg" fullWidth>
  <Building2 className="w-4 h-4 mr-2" />
  Ajouter une propriété
</Button>

<Button variant="outline" size="sm">
  <Heart className="w-4 h-4 mr-2" />
  Ajouter aux favoris
</Button>
```

### **2. Card Components**
```typescript
// Property Card
interface PropertyCardProps {
  property: Property;
  showFavorite?: boolean;
  showCompare?: boolean;
  layout: 'grid' | 'list';
  onClick?: (property: Property) => void;
}

// Usage
<PropertyCard
  property={property}
  layout="grid"
  showFavorite
  showCompare
  onClick={handlePropertyClick}
/>

// Stats Card
interface StatsCardProps {
  title: string;
  value: string | number;
  change?: {
    value: number;
    trend: 'up' | 'down';
    period: string;
  };
  icon: React.ReactNode;
  color?: 'blue' | 'green' | 'purple' | 'orange' | 'red';
}
```

### **3. Form Components**
```typescript
// Advanced Input
interface InputProps {
  type: 'text' | 'email' | 'tel' | 'password' | 'number';
  label: string;
  placeholder?: string;
  error?: string;
  helper?: string;
  required?: boolean;
  disabled?: boolean;
  leftIcon?: React.ReactNode;
  rightIcon?: React.ReactNode;
  validation?: ValidationRule[];
}

// Usage
<Input
  type="email"
  label="Adresse email"
  placeholder="jean.dupont@email.com"
  required
  leftIcon={<Mail className="w-4 h-4" />}
  error={errors.email}
  validation={[emailValidator, requiredValidator]}
/>

// Range Slider
interface RangeSliderProps {
  min: number;
  max: number;
  value: [number, number];
  onChange: (value: [number, number]) => void;
  label: string;
  unit?: string;
  step?: number;
}
```

---

## 🎨 LAYOUT SYSTEMS

### **1. Grid System**
```css
/* Responsive Grid */
.grid {
  display: grid;
  gap: var(--grid-gap, 1rem);
}

.grid-cols-1 { grid-template-columns: repeat(1, minmax(0, 1fr)); }
.grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
.grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.grid-cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }

/* Responsive Grid */
@media (min-width: 768px) {
  .md\:grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .md\:grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .md\:grid-cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}

@media (min-width: 1024px) {
  .lg\:grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .lg\:grid-cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}
```

### **2. Container System**
```css
.container {
  width: 100%;
  margin: 0 auto;
  padding: 0 1rem;
}

@media (min-width: 640px) { .container { max-width: 640px; } }
@media (min-width: 768px) { .container { max-width: 768px; } }
@media (min-width: 1024px) { .container { max-width: 1024px; } }
@media (min-width: 1280px) { .container { max-width: 1280px; } }
@media (min-width: 1536px) { .container { max-width: 1536px; } }
```

### **3. Spacing System**
```css
:root {
  /* Spacing Scale */
  --space-0: 0;
  --space-1: 0.25rem;   /* 4px */
  --space-2: 0.5rem;    /* 8px */
  --space-3: 0.75rem;   /* 12px */
  --space-4: 1rem;      /* 16px */
  --space-5: 1.25rem;   /* 20px */
  --space-6: 1.5rem;    /* 24px */
  --space-8: 2rem;      /* 32px */
  --space-10: 2.5rem;   /* 40px */
  --space-12: 3rem;     /* 48px */
  --space-16: 4rem;     /* 64px */
  --space-20: 5rem;     /* 80px */
  --space-24: 6rem;     /* 96px */
  --space-32: 8rem;     /* 128px */
}
```

---

## 🎨 PAGE LAYOUTS

### **1. Dashboard Layouts**
```typescript
// Client Dashboard
const ClientDashboard = () => {
  return (
    <DashboardLayout role="client">
      <DashboardHeader>
        <WelcomeMessage user={user} />
        <QuickActions />
      </DashboardHeader>
      
      <main className="grid gap-6">
        <StatsGrid stats={clientStats} />
        <SearchSection />
        <RecommendedProperties />
        <RecentActivity />
      </main>
    </DashboardLayout>
  );
};

// Owner Dashboard
const OwnerDashboard = () => {
  return (
    <DashboardLayout role="owner">
      <DashboardHeader>
        <RevenueOverview />
        <AddPropertyButton />
      </DashboardHeader>
      
      <main className="grid gap-6">
        <StatsGrid stats={ownerStats} />
        <PropertyManagement />
        <ReservationQueue />
        <PaymentHistory />
      </main>
    </DashboardLayout>
  );
};

// Admin Dashboard
const AdminDashboard = () => {
  return (
    <DashboardLayout role="admin">
      <DashboardHeader>
        <SystemHealth />
        <AdminActions />
      </DashboardHeader>
      
      <main className="grid gap-6">
        <GlobalStats />
        <PendingReviews />
        <FraudAlerts />
        <SystemMetrics />
      </main>
    </DashboardLayout>
  );
};
```

### **2. Property Detail Layout**
```typescript
const PropertyDetailPage = () => {
  return (
    <PropertyLayout>
      {/* Hero Section */}
      <PropertyHero>
        <ImageGallery />
        <PropertyTitle />
        <PriceTag />
        <ActionButtons />
      </PropertyHero>
      
      {/* Content Grid */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {/* Main Content */}
        <div className="lg:col-span-2 space-y-6">
          <PropertyDescription />
          <PropertyFeatures />
          <LocationMap />
          <SimilarProperties />
        </div>
        
        {/* Sidebar */}
        <div className="space-y-6">
          <ContactOwner />
          <ScheduleVisit />
          <PropertyDocuments />
          <NeighborhoodInfo />
        </div>
      </div>
    </PropertyLayout>
  );
};
```

---

## 🎨 MICRO-INTERACTIONS

### **1. Loading States**
```typescript
// Skeleton Loading
const PropertyCardSkeleton = () => (
  <div className="animate-pulse">
    <div className="bg-gray-300 h-48 rounded-lg mb-4"></div>
    <div className="h-4 bg-gray-300 rounded mb-2"></div>
    <div className="h-4 bg-gray-300 rounded w-3/4"></div>
  </div>
);

// Button Loading
const LoadingButton = ({ loading, children, ...props }) => (
  <Button {...props} disabled={loading}>
    {loading && <Spinner className="w-4 h-4 mr-2 animate-spin" />}
    {children}
  </Button>
);
```

### **2. Hover Effects**
```css
/* Card Hover */
.property-card {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.property-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
}

/* Button Hover */
.btn-primary {
  background: linear-gradient(135deg, var(--primary-500), var(--primary-600));
  transition: all 0.2s ease;
}

.btn-primary:hover {
  background: linear-gradient(135deg, var(--primary-600), var(--primary-700));
  transform: translateY(-1px);
  box-shadow: 0 10px 20px -5px rgba(59, 130, 246, 0.4);
}
```

### **3. Transitions**
```css
/* Page Transitions */
.page-enter {
  opacity: 0;
  transform: translateX(20px);
}

.page-enter-active {
  opacity: 1;
  transform: translateX(0);
  transition: all 0.3s ease;
}

.page-exit {
  opacity: 1;
  transform: translateX(0);
}

.page-exit-active {
  opacity: 0;
  transform: translateX(-20px);
  transition: all 0.3s ease;
}
```

---

## 🎨 RESPONSIVE DESIGN

### **Breakpoint System**
```css
:root {
  /* Breakpoints */
  --breakpoint-sm: 640px;   /* Mobile landscape */
  --breakpoint-md: 768px;   /* Tablet */
  --breakpoint-lg: 1024px;  /* Desktop */
  --breakpoint-xl: 1280px;  /* Large desktop */
  --breakpoint-2xl: 1536px; /* Extra large */
}

/* Mobile First Approach */
.property-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1rem;
}

@media (min-width: 768px) {
  .property-grid {
    grid-template-columns: repeat(2, 1fr);
    gap: 1.5rem;
  }
}

@media (min-width: 1024px) {
  .property-grid {
    grid-template-columns: repeat(3, 1fr);
    gap: 2rem;
  }
}

@media (min-width: 1280px) {
  .property-grid {
    grid-template-columns: repeat(4, 1fr);
  }
}
```

### **Mobile Optimizations**
```css
/* Touch Targets */
@media (max-width: 768px) {
  .btn {
    min-height: 44px;  /* iOS touch target */
    min-width: 44px;
  }
  
  .nav-link {
    padding: 12px 16px;
  }
  
  .form-input {
    font-size: 16px;  /* Prevent zoom on iOS */
  }
}

/* Mobile Navigation */
.mobile-nav {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  background: white;
  border-top: 1px solid var(--gray-200);
  padding: 8px 0;
  z-index: 50;
}

.mobile-nav-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 8px;
  color: var(--gray-600);
  text-decoration: none;
  font-size: 0.75rem;
}

.mobile-nav-item.active {
  color: var(--primary-500);
}
```

---

## 🎨 DARK MODE

### **Theme System**
```typescript
// Theme Context
const ThemeContext = createContext({
  theme: 'light',
  toggleTheme: () => {},
});

// Theme Provider
const ThemeProvider = ({ children }) => {
  const [theme, setTheme] = useState('light');
  
  const toggleTheme = () => {
    setTheme(prev => prev === 'light' ? 'dark' : 'light');
    localStorage.setItem('theme', theme === 'light' ? 'dark' : 'light');
  };
  
  useEffect(() => {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) setTheme(savedTheme);
  }, []);
  
  return (
    <ThemeContext.Provider value={{ theme, toggleTheme }}>
      <div className={`theme-${theme}`}>
        {children}
      </div>
    </ThemeContext.Provider>
  );
};
```

### **Dark Mode Styles**
```css
/* Dark Mode Variables */
[data-theme="dark"] {
  --bg-primary: var(--dark-bg);
  --bg-secondary: var(--dark-surface);
  --bg-tertiary: var(--dark-border);
  --text-primary: var(--dark-text);
  --text-secondary: var(--dark-text-secondary);
  --border-color: var(--dark-border);
}

/* Dark Mode Components */
[data-theme="dark"] .card {
  background: var(--bg-secondary);
  border-color: var(--border-color);
}

[data-theme="dark"] .text-primary {
  color: var(--text-primary);
}

[data-theme="dark"] .text-secondary {
  color: var(--text-secondary);
}
```

---

## 🎨 ACCESSIBILITY

### **ARIA Labels**
```typescript
// Accessible Button
const AccessibleButton = ({ children, ...props }) => (
  <button
    {...props}
    aria-label={props.ariaLabel || children}
    role="button"
    tabIndex={props.disabled ? -1 : 0}
  >
    {children}
  </button>
);

// Accessible Form
const AccessibleInput = ({ label, error, ...props }) => (
  <div className="form-group">
    <label htmlFor={props.id} className="form-label">
      {label}
      {props.required && <span className="required" aria-label="Required">*</span>}
    </label>
    <input
      {...props}
      aria-invalid={!!error}
      aria-describedby={error ? `${props.id}-error` : undefined}
    />
    {error && (
      <div id={`${props.id}-error`} className="error-message" role="alert">
        {error}
      </div>
    )}
  </div>
);
```

### **Keyboard Navigation**
```css
/* Focus Styles */
.focus-visible {
  outline: 2px solid var(--primary-500);
  outline-offset: 2px;
}

/* Skip Links */
.skip-link {
  position: absolute;
  top: -40px;
  left: 6px;
  background: var(--primary-500);
  color: white;
  padding: 8px;
  text-decoration: none;
  border-radius: 4px;
  z-index: 100;
}

.skip-link:focus {
  top: 6px;
}
```

---

## 🎨 PERFORMANCE OPTIMIZATIONS

### **Image Optimization**
```typescript
// Responsive Images
const ResponsiveImage = ({ src, alt, sizes, ...props }) => (
  <picture>
    <source
      srcSet={`${src}?format=webp&w=400 400w, ${src}?format=webp&w=800 800w`}
      type="image/webp"
    />
    <img
      src={`${src}?w=800`}
      alt={alt}
      loading="lazy"
      decoding="async"
      {...props}
    />
  </picture>
);
```

### **Component Lazy Loading**
```typescript
// Lazy Load Components
const PropertyCard = lazy(() => import('./PropertyCard'));
const MapComponent = lazy(() => import('./MapComponent'));

// Usage with Suspense
<Suspense fallback={<PropertyCardSkeleton />}>
  <PropertyCard property={property} />
</Suspense>
```

---

## 🎨 DESIGN TOKENS

### **Component Tokens**
```css
:root {
  /* Button Tokens */
  --btn-padding-x: 1rem;
  --btn-padding-y: 0.5rem;
  --btn-border-radius: 0.5rem;
  --btn-font-weight: 500;
  --btn-transition: all 0.2s ease;

  /* Card Tokens */
  --card-padding: 1.5rem;
  --card-border-radius: 0.75rem;
  --card-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
  --card-shadow-hover: 0 10px 25px rgba(0, 0, 0, 0.1);

  /* Form Tokens */
  --input-padding-x: 0.75rem;
  --input-padding-y: 0.5rem;
  --input-border-radius: 0.375rem;
  --input-border-color: var(--gray-300);
  --input-border-focus: var(--primary-500);
}
```

---

Ce design system garantit **cohérence visuelle**, **accessibilité universelle**, **performance optimale**, et **scalabilité technique** pour une plateforme immobilière de niveau international.

**Prochaine étape** : Implémenter les composants React avec ce design system ou créer les maquettes Figma complètes ?
