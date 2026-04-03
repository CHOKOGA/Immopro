'use client';

/**
 * Composant CheckoutPanel — Interface de paiement avec sélection du provider.
 * Gère MTN MoMo (push USSD), Orange Money (redirect) et virement bancaire.
 * Polling automatique pour les paiements Mobile Money.
 */

import { useState, useEffect, useRef } from 'react';
import { useMutation, useQuery } from '@tanstack/react-query';
import { paymentApi } from '@/lib/api/payments';
import { Phone, Building2, Shield, CheckCircle, XCircle, Loader2, ChevronDown, ChevronUp } from 'lucide-react';

type Provider = 'mtn_momo' | 'orange_money' | 'bank_transfer';
type PaymentStatus = 'idle' | 'pending' | 'processing' | 'completed' | 'failed';

interface CheckoutPanelProps {
  reservation: {
    id: string;
    reference: string;
    property_price: number;
    currency: string;
    expires_at: string;
    property: { title: string; city: string; listing_type: string };
  };
  onPaymentComplete?: () => void;
}

const PROVIDERS = [
  {
    id: 'mtn_momo' as Provider,
    name: 'MTN Mobile Money',
    icon: '🟡',
    description: 'Paiement push USSD sur votre téléphone',
    color: 'border-yellow-400 bg-yellow-50 dark:bg-yellow-900/20',
    selectedColor: 'border-yellow-500 bg-yellow-50 dark:bg-yellow-900/30',
    requiresPhone: true,
  },
  {
    id: 'orange_money' as Provider,
    name: 'Orange Money',
    icon: '🟠',
    description: 'Redirection vers Orange Money',
    color: 'border-orange-400 bg-orange-50 dark:bg-orange-900/20',
    selectedColor: 'border-orange-500 bg-orange-50 dark:bg-orange-900/30',
    requiresPhone: true,
  },
  {
    id: 'bank_transfer' as Provider,
    name: 'Virement bancaire',
    icon: '🏦',
    description: 'BEAC / BCEAO — Coordonnées fournies',
    color: 'border-green-400 bg-green-50 dark:bg-green-900/20',
    selectedColor: 'border-green-500 bg-green-50 dark:bg-green-900/30',
    requiresPhone: false,
  },
];

export function CheckoutPanel({ reservation, onPaymentComplete }: CheckoutPanelProps) {
  const [selectedProvider, setSelectedProvider] = useState<Provider | null>(null);
  const [phoneNumber, setPhoneNumber] = useState('');
  const [transactionId, setTransactionId] = useState<string | null>(null);
  const [paymentStatus, setPaymentStatus] = useState<PaymentStatus>('idle');
  const [bankDetails, setBankDetails] = useState<Record<string, string> | null>(null);
  const [useEscrow, setUseEscrow] = useState(false);
  const [useInstallments, setUseInstallments] = useState(false);
  const [installmentCount, setInstallmentCount] = useState<2 | 3>(2);
  const [showAdvanced, setShowAdvanced] = useState(false);
  const pollingRef = useRef<ReturnType<typeof setInterval> | null>(null);

  const price = reservation.property_price;
  const currency = reservation.currency;
  const installmentAmount = useInstallments ? Math.ceil(price / installmentCount) : price;

  // ── Mutation : initier le paiement ───────────────────────────────────────
  const initiateMutation = useMutation({
    mutationFn: () => paymentApi.initiate(reservation.id, {
      provider:     selectedProvider!,
      amount:       useInstallments ? installmentAmount : price,
      phone_number: phoneNumber || undefined,
      type:         useInstallments ? 'deposit' : 'full_payment',
    }),
    onSuccess: (res) => {
      const { transaction_id, status, redirect_url, bank_details } = res.data.data;
      setTransactionId(transaction_id);

      if (status === 'completed') {
        setPaymentStatus('completed');
        onPaymentComplete?.();
        return;
      }

      if (redirect_url) {
        window.location.href = redirect_url; // Orange Money
        return;
      }

      if (bank_details) {
        setBankDetails(bank_details);
        setPaymentStatus('pending');
        return;
      }

      // MTN MoMo : démarrer le polling
      setPaymentStatus('processing');
      startPolling(transaction_id);
    },
    onError: () => setPaymentStatus('failed'),
  });

  // ── Polling du statut MTN MoMo ────────────────────────────────────────────
  const startPolling = (txId: string) => {
    let attempts = 0;
    pollingRef.current = setInterval(async () => {
      attempts++;
      if (attempts > 24) { // max 2 min (24 × 5s)
        clearInterval(pollingRef.current!);
        setPaymentStatus('failed');
        return;
      }

      try {
        const res = await paymentApi.checkStatus(txId);
        const status = res.data.data.status;

        if (status === 'completed') {
          clearInterval(pollingRef.current!);
          setPaymentStatus('completed');
          onPaymentComplete?.();
        } else if (status === 'failed') {
          clearInterval(pollingRef.current!);
          setPaymentStatus('failed');
        }
      } catch { /* continuer le polling */ }
    }, 5000);
  };

  useEffect(() => {
    return () => { if (pollingRef.current) clearInterval(pollingRef.current); };
  }, []);

  const provider = PROVIDERS.find((p) => p.id === selectedProvider);

  // ── Rendu états ───────────────────────────────────────────────────────────

  if (paymentStatus === 'completed') {
    return (
      <div className="text-center py-10 space-y-4">
        <div className="w-16 h-16 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center mx-auto">
          <CheckCircle size={32} className="text-green-600" />
        </div>
        <h3 className="text-lg font-bold text-gray-900 dark:text-white">Paiement confirmé !</h3>
        <p className="text-sm text-gray-500">
          Votre transaction a été traitée avec succès.<br/>
          Un reçu PDF a été généré et envoyé par email.
        </p>
        {transactionId && (
          <button
            onClick={async () => {
              const res = await paymentApi.getReceipt(transactionId);
              window.open(res.data.data.url, '_blank');
            }}
            className="flex items-center gap-2 mx-auto px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
          >
            Télécharger le reçu PDF
          </button>
        )}
      </div>
    );
  }

  if (paymentStatus === 'processing' && selectedProvider === 'mtn_momo') {
    return (
      <div className="text-center py-10 space-y-4">
        <div className="w-16 h-16 bg-yellow-100 dark:bg-yellow-900/30 rounded-full flex items-center justify-center mx-auto">
          <Loader2 size={32} className="text-yellow-600 animate-spin" />
        </div>
        <h3 className="text-base font-semibold text-gray-900 dark:text-white">
          Vérifiez votre téléphone
        </h3>
        <p className="text-sm text-gray-500">
          Un message USSD vous a été envoyé au <strong>{phoneNumber}</strong>.<br/>
          Validez le paiement de <strong>{price.toLocaleString()} {currency}</strong>.
        </p>
        <div className="flex items-center justify-center gap-2 text-xs text-gray-400">
          <Loader2 size={12} className="animate-spin" />
          Attente de confirmation...
        </div>
        <button
          onClick={() => { clearInterval(pollingRef.current!); setPaymentStatus('idle'); setTransactionId(null); }}
          className="text-xs text-red-500 hover:text-red-700"
        >
          Annuler
        </button>
      </div>
    );
  }

  if (paymentStatus === 'failed') {
    return (
      <div className="text-center py-8 space-y-4">
        <div className="w-14 h-14 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mx-auto">
          <XCircle size={28} className="text-red-600" />
        </div>
        <p className="text-sm font-medium text-red-700 dark:text-red-400">Paiement échoué</p>
        <p className="text-xs text-gray-500">Vérifiez votre solde et réessayez.</p>
        <button onClick={() => setPaymentStatus('idle')} className="px-4 py-2 rounded-lg bg-green-600 text-white text-sm hover:bg-green-700 transition-colors">
          Réessayer
        </button>
      </div>
    );
  }

  // Affichage des coordonnées bancaires
  if (bankDetails) {
    return (
      <div className="space-y-4">
        <p className="text-sm font-semibold text-gray-900 dark:text-white">Instructions de virement</p>
        <div className="bg-green-50 dark:bg-green-900/20 rounded-xl p-4 space-y-2 font-mono text-xs">
          {Object.entries(bankDetails).filter(([k]) => k !== 'instructions').map(([key, value]) => (
            <div key={key} className="flex justify-between">
              <span className="text-gray-500 capitalize">{key.replace(/_/g, ' ')}</span>
              <span className="font-medium text-gray-900 dark:text-white">{String(value)}</span>
            </div>
          ))}
        </div>
        <p className="text-xs text-green-800 dark:text-green-300 bg-green-50 dark:bg-green-900/20 rounded-lg p-3">
          {bankDetails.instructions}
        </p>
        <p className="text-xs text-gray-400 text-center">
          La confirmation sera traitée sous 24–48h ouvrables.
        </p>
      </div>
    );
  }

  // ── Interface principale ──────────────────────────────────────────────────
  return (
    <div className="space-y-5">

      {/* Récapitulatif */}
      <div className="bg-gray-50 dark:bg-gray-800 rounded-xl p-4 space-y-2">
        <p className="text-xs text-gray-500 uppercase tracking-wide">À payer</p>
        <p className="text-2xl font-bold text-gray-900 dark:text-white">
          {useInstallments
            ? `${installmentAmount.toLocaleString()} ${currency} × ${installmentCount}`
            : `${price.toLocaleString()} ${currency}`
          }
        </p>
        <p className="text-xs text-gray-500 truncate">{reservation.property.title}</p>
      </div>

      {/* Options avancées */}
      <button onClick={() => setShowAdvanced((v) => !v)}
        className="flex items-center gap-1 text-xs text-green-600 hover:text-green-700">
        {showAdvanced ? <ChevronUp size={14}/> : <ChevronDown size={14}/>}
        Options de paiement
      </button>

      {showAdvanced && (
        <div className="space-y-3 pl-3 border-l-2 border-green-200 dark:border-green-800">
          <label className="flex items-center gap-2.5 cursor-pointer">
            <input type="checkbox" checked={useInstallments} onChange={(e) => setUseInstallments(e.target.checked)}
              className="w-4 h-4 rounded text-green-600"/>
            <div>
              <p className="text-sm text-gray-700 dark:text-gray-300">Paiement fractionné</p>
              <p className="text-xs text-gray-400">Répartissez en 2 ou 3 versements mensuels</p>
            </div>
          </label>

          {useInstallments && (
            <div className="flex gap-2 ml-6">
              {([2, 3] as const).map((n) => (
                <button key={n} onClick={() => setInstallmentCount(n)}
                  className={`px-3 py-1.5 rounded-lg text-xs border ${installmentCount === n ? 'bg-green-600 text-white border-green-600' : 'border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300'}`}>
                  {n} versements
                </button>
              ))}
            </div>
          )}

          <label className="flex items-center gap-2.5 cursor-pointer">
            <input type="checkbox" checked={useEscrow} onChange={(e) => setUseEscrow(e.target.checked)}
              className="w-4 h-4 rounded text-green-600"/>
            <div>
              <p className="text-sm text-gray-700 dark:text-gray-300 flex items-center gap-1">
                <Shield size={14} className="text-teal-500"/> Paiement escrow
              </p>
              <p className="text-xs text-gray-400">Fonds séquestrés jusqu'à la signature de l'acte</p>
            </div>
          </label>
        </div>
      )}

      {/* Sélection provider */}
      <div className="space-y-2">
        <p className="text-xs font-medium text-gray-700 dark:text-gray-300 uppercase tracking-wide">Mode de paiement</p>
        {PROVIDERS.map((p) => (
          <button
            key={p.id}
            onClick={() => setSelectedProvider(p.id)}
            className={`w-full flex items-center gap-3 p-3.5 rounded-xl border-2 transition-all text-left ${
              selectedProvider === p.id ? p.selectedColor + ' border-2' : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600'
            }`}
          >
            <span className="text-xl">{p.icon}</span>
            <div className="flex-1">
              <p className="text-sm font-medium text-gray-800 dark:text-gray-200">{p.name}</p>
              <p className="text-xs text-gray-400">{p.description}</p>
            </div>
            {selectedProvider === p.id && <CheckCircle size={16} className="text-green-600 flex-shrink-0" />}
          </button>
        ))}
      </div>

      {/* Numéro de téléphone (Mobile Money) */}
      {provider?.requiresPhone && selectedProvider && (
        <div>
          <label className="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">
            <Phone size={12} className="inline mr-1"/> Numéro Mobile Money
          </label>
          <input
            type="tel"
            value={phoneNumber}
            onChange={(e) => setPhoneNumber(e.target.value)}
            placeholder="+237 6XX XXX XXX"
            className="w-full text-sm px-3 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500"
          />
        </div>
      )}

      {/* Bouton de paiement */}
      <button
        onClick={() => initiateMutation.mutate()}
        disabled={! selectedProvider || (provider?.requiresPhone && ! phoneNumber) || initiateMutation.isPending}
        className="w-full py-3.5 rounded-xl bg-green-600 text-white font-semibold text-sm hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
      >
        {initiateMutation.isPending ? (
          <span className="flex items-center justify-center gap-2">
            <Loader2 size={16} className="animate-spin"/>
            Traitement...
          </span>
        ) : (
          `Payer ${useInstallments ? `${installmentAmount.toLocaleString()} ${currency}` : `${price.toLocaleString()} ${currency}`}`
        )}
      </button>

      <p className="text-xs text-gray-400 text-center flex items-center justify-center gap-1">
        <Shield size={11}/> Paiement sécurisé · Chiffrement 256-bit
      </p>
    </div>
  );
}
