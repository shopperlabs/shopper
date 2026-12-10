import type { ResourceId } from './common'
import type { Zone } from './zone'

/**
 * Check if a currency code does not use subunits (e.g., JPY, KRW).
 */
export function isNoDivisionCurrency(currency: string): boolean {
  return [
    'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG',
    'RWF', 'VND', 'VUV', 'XAF', 'XAG', 'XAU', 'XDR', 'XOF', 'XPF',
  ].includes(currency)
}

/**
 * Decimal places of the currency's smallest unit: 0 for JPY, 3 for KWD, 2 otherwise.
 */
export function currencyDecimals(currency: string): number {
  if (isNoDivisionCurrency(currency)) {
    return 0
  }

  return ['BHD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND'].includes(currency) ? 3 : 2
}

/**
 * Currency model.
 */
export interface Currency {
  id: ResourceId
  /** The stable public identifier (ULID) exposed by the API. */
  public_id?: string
  /** The name of the currency. */
  name: string
  /** The code of the currency (e.g., USD, EUR). */
  code: string
  /** The symbol of the currency (e.g., $, €). */
  symbol: string
  /** The format pattern for displaying amounts. */
  format: string
  /** The exchange rate relative to the base currency. */
  exchange_rate: number
  /** Whether the currency is enabled. */
  is_enabled: boolean
  /** The zone using this currency. */
  zone?: Zone
}
