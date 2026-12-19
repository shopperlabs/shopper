import type { CarrierOption } from './carrier'
import type { Channel } from './channel'
import type { Entity, Metadata, ResourceId } from './common'
import type { Customer } from './customer'
import type { ProductFile } from './media'
import type { PaymentMethod } from './payment_method'
import type { OrderTaxLine } from './tax'
import type { Zone } from './zone'

export enum OrderStatus {
  NEW = 'new',
  PROCESSING = 'processing',
  COMPLETED = 'completed',
  CANCELLED = 'cancelled',
  ARCHIVED = 'archived',
}

export enum PaymentStatus {
  PENDING = 'pending',
  AUTHORIZED = 'authorized',
  PARTIALLY_PAID = 'partially_paid',
  PAID = 'paid',
  PARTIALLY_REFUNDED = 'partially_refunded',
  REFUNDED = 'refunded',
  VOIDED = 'voided',
}

export enum ShippingStatus {
  UNFULFILLED = 'unfulfilled',
  PARTIALLY_SHIPPED = 'partially_shipped',
  SHIPPED = 'shipped',
  PARTIALLY_DELIVERED = 'partially_delivered',
  DELIVERED = 'delivered',
  PARTIALLY_RETURNED = 'partially_returned',
  RETURNED = 'returned',
}

export enum ShipmentStatus {
  PENDING = 'pending',
  PICKED_UP = 'picked_up',
  IN_TRANSIT = 'in_transit',
  AT_SORTING_CENTER = 'at_sorting_center',
  OUT_FOR_DELIVERY = 'out_for_delivery',
  DELIVERED = 'delivered',
  DELIVERY_FAILED = 'delivery_failed',
  RETURNED = 'returned',
}

export enum FulfillmentStatus {
  PENDING = 'pending',
  FORWARDED_TO_SUPPLIER = 'forwarded_to_supplier',
  PROCESSING = 'processing',
  SHIPPED = 'shipped',
  DELIVERED = 'delivered',
  CANCELLED = 'cancelled',
}

export enum OrderRefundStatus {
  AWAITING = 'awaiting',
  PENDING = 'pending',
  TREATMENT = 'treatment',
  PARTIAL_REFUND = 'partial_refund',
  REFUNDED = 'refunded',
  REJECTED = 'rejected',
  CANCELLED = 'cancelled',
}

/**
 * Order model.
 */
export interface Order extends Entity {
  /** The order number. */
  number: string
  /** The total price amount (in cents). */
  price_amount: number
  /** The tax amount (in cents). */
  tax_amount: number | null
  /** Whether the prices include tax, frozen when the order was placed (null on older orders). */
  tax_inclusive?: boolean | null
  /** The frozen shipping price charged on the order (in cents). */
  shipping_amount?: number | null
  /** The part of tax_amount charged on shipping (in cents, store API). */
  shipping_tax_total?: number
  /** The name of the carrier the delivery was bought from (store API). */
  shipping_carrier_name?: string | null
  /** The name of the shipping service the delivery was bought with. */
  shipping_service_name?: string | null
  /** The items total in cents ((unit price * qty) - discount, store API). */
  total?: number
  /** The notes for the order. */
  notes: string | null
  /** The currency code for the order. */
  currency_code: string
  /** The contact email of the order (store API). */
  email?: string | null
  /** The order status. */
  status: OrderStatus
  /** The payment status. */
  payment_status: PaymentStatus
  amount_due?: number
  /** The shipping status. */
  shipping_status: ShippingStatus
  /** The date the order was cancelled. */
  cancelled_at: string | null
  /** The date the order was archived. */
  archived_at: string | null
  /** The zone ID. */
  zone_id: ResourceId | null
  /** The shipping address ID. */
  shipping_address_id: ResourceId | null
  /** The billing address ID. */
  billing_address_id: ResourceId | null
  /** The payment method ID. */
  payment_method_id: ResourceId | null
  /** The customer ID. */
  customer_id: ResourceId | null
  /** The channel ID. */
  channel_id: ResourceId | null
  /** The parent order ID (for split orders). */
  parent_order_id: ResourceId | null
  /** The metadata of the order. */
  metadata?: Metadata
  /** The shipping option ID. */
  shipping_option_id?: ResourceId | null
  /** The shipping option. */
  shippingOption?: CarrierOption
  /** The shipping address, when expanded through `include=shippingAddress`. */
  shippingAddress?: OrderAddress | null
  /** The billing address, when expanded through `include=billingAddress`. */
  billingAddress?: OrderAddress | null
  /** The payment method, when expanded through `include=paymentMethod`. */
  paymentMethod?: PaymentMethod | null
  /** The zone. */
  zone?: Zone | null
  /** The channel. */
  channel?: Channel | null
  /** The parent order. */
  parent?: Order | null
  /** The customer. */
  customer?: Customer
  /** The order items. */
  items?: OrderItem[]
  /** The order shippings. */
  shippings?: OrderShipping[]
  /** The child orders (for split orders). */
  children?: Order[]
  /** The refunds for the order. */
  refunds?: OrderRefund[]
}

/**
 * OrderItem model.
 */
export interface OrderItem extends Entity {
  /** The name of the order item. */
  name: string
  /** The quantity of the order item. */
  quantity: number
  /** The unit price amount (in cents). */
  unit_price_amount: number
  /** The tax amount (in cents). */
  tax_amount: number
  /** The discount amount (in cents). */
  discount_amount: number
  /** The computed total (unit_price_amount * quantity). */
  total: number
  /** The SKU of the order item. */
  sku: string | null
  /** The product ID. */
  product_id: ResourceId
  /** The product type (morph type). */
  product_type: string
  /** The order ID. */
  order_id: ResourceId
  /** The order shipping ID. */
  order_shipping_id: ResourceId | null
  /** The fulfillment status. */
  fulfillment_status: FulfillmentStatus | null
  /** The metadata copied from the cart line. */
  metadata: Metadata
  /** The files to download, on a virtual product line of a paid order retrieved from the account. */
  files?: ProductFile[]
  /** The order. */
  order?: Order
  /** The tax lines. */
  taxLines?: OrderTaxLine[]
  /** The shipment. */
  shipment?: OrderShipping
}

/**
 * OrderAddress model.
 */
export interface OrderAddress extends Entity {
  /** The first name. */
  first_name: string | null
  /** The last name. */
  last_name: string
  /** The computed full name. */
  full_name: string
  /** The street address. */
  street_address: string
  /** The additional street address. */
  street_address_plus: string | null
  /** The postal code. */
  postal_code: string
  /** The city. */
  city: string
  /** The state/province. */
  state: string | null
  /** The company name. */
  company: string | null
  /** The phone number. */
  phone: string | null
  /** The country name. */
  country_name: string | null
  /** The customer ID. */
  customer_id?: ResourceId | null
  /** The customer. */
  customer?: Customer
}

/**
 * OrderShipping model.
 */
export interface OrderShipping extends Entity {
  /** The shipment status. */
  status: ShipmentStatus | null
  /** The display name of the carrier (store API). */
  carrier_name?: string | null
  /** The date the order was shipped. */
  shipped_at: string | null
  /** The date the order was received. */
  received_at: string | null
  /** The date the order was returned. */
  returned_at: string | null
  /** The tracking number. */
  tracking_number: string | null
  /** The tracking URL. */
  tracking_url: string | null
  /** The shipping voucher data. */
  voucher: Record<string, unknown> | null
  /** The order ID. */
  order_id: ResourceId
  /** The carrier ID. */
  carrier_id: ResourceId | null
  /** The order. */
  order?: Order
  /** The carrier. */
  carrier?: import('./carrier').Carrier
  /** The items in this shipment. */
  items?: OrderItem[]
  /** The shipment tracking events. */
  events?: OrderShippingEvent[]
}

/**
 * OrderShippingEvent model.
 */
export interface OrderShippingEvent {
  id?: ResourceId
  /** The event status. */
  status: ShipmentStatus
  /** The description of the event. */
  description: string | null
  /** The location of the event. */
  location: string | null
  /** The latitude of the event. */
  latitude?: number | null
  /** The longitude of the event. */
  longitude?: number | null
  /** The metadata of the event. */
  metadata?: Metadata
  /** The date the event occurred. */
  occurred_at: string
  /** The creation date. */
  created_at?: string
  /** The order shipping ID. */
  order_shipping_id?: ResourceId
  /** The shipment this event belongs to. */
  shipment?: OrderShipping
}

/**
 * OrderRefund model.
 */
export interface OrderRefund extends Entity {
  /** The reason for the refund. */
  reason: string | null
  /** The refund amount (in cents). */
  amount: number
  /** The refund status. */
  status: OrderRefundStatus
  /** Additional notes. */
  notes: string | null
  /** The currency code. */
  currency: string
  /** The order ID. */
  order_id: ResourceId
  /** The user ID who processed the refund. */
  user_id: ResourceId | null
  /** The metadata of the refund. */
  metadata: Metadata
  /** The order. */
  order?: Order
}
