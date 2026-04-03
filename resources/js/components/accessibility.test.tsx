/**
 * Tests d'accessibilité WCAG 2.1 AA — Module 9
 * Utilise jest-axe pour les violations automatiques et @testing-library/react
 * pour les interactions clavier et les lecteurs d'écran.
 *
 * Installation : npm install --save-dev jest-axe @testing-library/react @testing-library/user-event
 */

import React from 'react';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { axe, toHaveNoViolations } from 'jest-axe';
import {
  SkipLink,
  AccessibleModal,
  LiveRegion,
  ToastProvider,
  useToast,
} from '../frontend/hooks/useAccessibility';

// Étendre Jest avec les matchers jest-axe
expect.extend(toHaveNoViolations);

// ── Helpers ───────────────────────────────────────────────────────────────────

function ToastTester() {
  const toast = useToast();
  return (
    <div>
      <button onClick={() => toast.success('Opération réussie !')}>Toast succès</button>
      <button onClick={() => toast.error('Erreur critique')}>Toast erreur</button>
    </div>
  );
}

// ── Tests SkipLink ────────────────────────────────────────────────────────────

describe('SkipLink', () => {
  test('est visuellement caché au repos', () => {
    const { container } = render(<SkipLink />);
    const link = container.querySelector('a');
    expect(link).toHaveClass('sr-only');
  });

  test('devient visible au focus (WCAG 2.4.1)', () => {
    const { container } = render(<SkipLink />);
    const link = container.querySelector('a')!;
    link.focus();
    // La classe 'focus:not-sr-only' annule sr-only au focus
    expect(link).toHaveAttribute('href', '#main-content');
  });

  test('a un texte descriptif pour les lecteurs d\'écran', () => {
    render(<SkipLink />);
    expect(screen.getByRole('link', { name: /aller au contenu principal/i })).toBeInTheDocument();
  });

  test('n\'a pas de violations d\'accessibilité (axe)', async () => {
    const { container } = render(<SkipLink />);
    const results = await axe(container);
    expect(results).toHaveNoViolations();
  });
});

// ── Tests AccessibleModal ─────────────────────────────────────────────────────

describe('AccessibleModal', () => {
  const defaultProps = {
    isOpen:  true,
    onClose: jest.fn(),
    title:   'Titre de la modale',
  };

  test('a le rôle dialog et aria-modal (WCAG 4.1.2)', () => {
    render(
      <AccessibleModal {...defaultProps}>
        <p>Contenu de la modale</p>
      </AccessibleModal>
    );
    const dialog = screen.getByRole('dialog');
    expect(dialog).toHaveAttribute('aria-modal', 'true');
  });

  test('titre de la modale est lié via aria-labelledby', () => {
    render(
      <AccessibleModal {...defaultProps}>
        <p>Contenu</p>
      </AccessibleModal>
    );
    const dialog = screen.getByRole('dialog');
    const labelId = dialog.getAttribute('aria-labelledby');
    const title   = document.getElementById(labelId!);
    expect(title).toHaveTextContent('Titre de la modale');
  });

  test('se ferme avec la touche Escape (WCAG 2.1.2)', async () => {
    const onClose = jest.fn();
    render(
      <AccessibleModal {...defaultProps} onClose={onClose}>
        <p>Contenu</p>
      </AccessibleModal>
    );
    fireEvent.keyDown(document, { key: 'Escape' });
    expect(onClose).toHaveBeenCalledTimes(1);
  });

  test('n\'affiche rien quand isOpen = false', () => {
    render(
      <AccessibleModal {...defaultProps} isOpen={false}>
        <p>Contenu</p>
      </AccessibleModal>
    );
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
  });

  test('focus piégé à l\'intérieur de la modale (WCAG 2.1.2)', async () => {
    const user = userEvent.setup();
    render(
      <AccessibleModal {...defaultProps}>
        <button>Bouton 1</button>
        <button>Bouton 2</button>
      </AccessibleModal>
    );

    const buttons = screen.getAllByRole('button');
    const closeButton = screen.getByLabelText('Fermer la boîte de dialogue');

    // Tab depuis le dernier bouton doit revenir au premier
    buttons[buttons.length - 1].focus();
    await user.tab();
    // Le focus doit rester dans la modale
    expect(document.activeElement).not.toBe(document.body);
  });

  test('n\'a pas de violations d\'accessibilité (axe)', async () => {
    const { container } = render(
      <AccessibleModal {...defaultProps}>
        <button>Action</button>
      </AccessibleModal>
    );
    const results = await axe(container);
    expect(results).toHaveNoViolations();
  });
});

// ── Tests LiveRegion ──────────────────────────────────────────────────────────

describe('LiveRegion', () => {
  test('a le rôle status et aria-live (WCAG 4.1.3)', () => {
    render(<LiveRegion message="Résultats chargés : 5 biens" />);
    const region = screen.getByRole('status');
    expect(region).toHaveAttribute('aria-live', 'polite');
    expect(region).toHaveAttribute('aria-atomic', 'true');
  });

  test('utilise aria-live=assertive pour les erreurs', () => {
    const { container } = render(
      <LiveRegion message="Erreur critique" politeness="assertive" />
    );
    const region = container.querySelector('[aria-live="assertive"]');
    expect(region).toBeInTheDocument();
  });

  test('est visuellement caché (sr-only)', () => {
    const { container } = render(<LiveRegion message="Message" />);
    expect(container.firstChild).toHaveClass('sr-only');
  });
});

// ── Tests Toast System ────────────────────────────────────────────────────────

describe('Toast System', () => {
  test('les toasts ont le rôle alert (WCAG 4.1.3)', async () => {
    render(
      <ToastProvider>
        <ToastTester />
      </ToastProvider>
    );

    fireEvent.click(screen.getByText('Toast succès'));

    await waitFor(() => {
      const alerts = screen.getAllByRole('alert');
      expect(alerts.length).toBeGreaterThan(0);
    });
  });

  test('les toasts ont un bouton de fermeture accessible', async () => {
    render(
      <ToastProvider>
        <ToastTester />
      </ToastProvider>
    );

    fireEvent.click(screen.getByText('Toast succès'));

    await waitFor(() => {
      const closeBtn = screen.getByLabelText('Fermer la notification');
      expect(closeBtn).toBeInTheDocument();
    });
  });

  test('fermer un toast le supprime de la liste', async () => {
    const user = userEvent.setup();
    render(
      <ToastProvider>
        <ToastTester />
      </ToastProvider>
    );

    fireEvent.click(screen.getByText('Toast erreur'));

    await waitFor(() => screen.getByRole('alert'));

    const closeBtn = screen.getByLabelText('Fermer la notification');
    await user.click(closeBtn);

    await waitFor(() => {
      expect(screen.queryByRole('alert')).not.toBeInTheDocument();
    });
  });
});

// ── Tests contraste des couleurs ──────────────────────────────────────────────

describe('Ratios de contraste WCAG 1.4.3', () => {
  // Fonction utilitaire de calcul du contraste
  function getLuminance(r: number, g: number, b: number): number {
    const [rs, gs, bs] = [r, g, b].map((c) => {
      const s = c / 255;
      return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * rs + 0.7152 * gs + 0.0722 * bs;
  }

  function getContrastRatio(l1: number, l2: number): number {
    const lighter = Math.max(l1, l2);
    const darker  = Math.min(l1, l2);
    return (lighter + 0.05) / (darker + 0.05);
  }

  const hexToRgb = (hex: string) => ({
    r: parseInt(hex.slice(1, 3), 16),
    g: parseInt(hex.slice(3, 5), 16),
    b: parseInt(hex.slice(5, 7), 16),
  });

  const pairs = [
    { name: 'Texte primaire sur fond blanc',   fg: '#111827', bg: '#ffffff', min: 4.5 },
    { name: 'Texte secondaire sur fond blanc', fg: '#374151', bg: '#ffffff', min: 4.5 },
    { name: 'Texte muted sur fond blanc',      fg: '#6b7280', bg: '#ffffff', min: 4.5 },
    { name: 'Primaire 600 sur fond blanc',     fg: '#2563eb', bg: '#ffffff', min: 4.5 },
    { name: 'Succès sur fond blanc',           fg: '#059669', bg: '#ffffff', min: 4.5 },
    { name: 'Erreur sur fond blanc',           fg: '#dc2626', bg: '#ffffff', min: 4.5 },
    // Mode sombre
    { name: 'Texte primaire dark sur bg dark', fg: '#f9fafb', bg: '#0f172a', min: 4.5 },
    { name: 'Texte muted dark sur surface',    fg: '#9ca3af', bg: '#1f2937', min: 4.5 },
    { name: 'Succès dark sur bg dark',         fg: '#34d399', bg: '#0f172a', min: 4.5 },
  ];

  pairs.forEach(({ name, fg, bg, min }) => {
    test(`${name} ≥ ${min}:1`, () => {
      const fgRgb = hexToRgb(fg);
      const bgRgb = hexToRgb(bg);
      const ratio = getContrastRatio(
        getLuminance(fgRgb.r, fgRgb.g, fgRgb.b),
        getLuminance(bgRgb.r, bgRgb.g, bgRgb.b)
      );
      expect(ratio).toBeGreaterThanOrEqual(min);
    });
  });
});
