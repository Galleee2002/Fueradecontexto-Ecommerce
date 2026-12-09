export type AdminProductRow = {
    id: number;
    name: string;
    typeName: string;
    active: boolean;
    stockTotal: number;
};

export type AdminPaginatorLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type AdminPaginated<T> = {
    data: T[];
    links: AdminPaginatorLink[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

export type AdminProductsIndexProps = {
    products: AdminPaginated<AdminProductRow>;
    perPage: number;
};

export type AdminProductTypeOption = {
    id: number;
    code: string;
    name: string;
};

export type AdminProductFormPayload = {
    id: number;
    name: string;
    description: string | null;
    active: boolean;
    productTypeId: number;
    weightGrams: number | null;
    widthCm: number | null;
    heightCm: number | null;
    lengthCm: number | null;
} | null;

export type AdminVariantRow = {
    id: number;
    size: string;
    color: string;
    stock: number;
};

export type AdminProductsFormProps = {
    product: AdminProductFormPayload;
    variants: AdminVariantRow[];
    productTypes: AdminProductTypeOption[];
    sizes: string[];
};

export type AdminSettingsProductType = {
    id: number;
    code: string;
    name: string;
    basePrice: number;
};

export type AdminSettingsPrintSize = {
    id: number;
    code: string;
    surcharge: number;
};

export type AdminSettingsEditProps = {
    shippingFreeFrom: number;
    productTypes: AdminSettingsProductType[];
    printSizes: AdminSettingsPrintSize[];
};

export type AdminOrderRow = {
    id: number;
    publicToken: string;
    status: string;
    statusLabel: string;
    customerName: string;
    email: string;
    total: number;
    createdAt: string | null;
    needsReview: boolean;
};

export type AdminOrdersIndexProps = {
    orders: AdminPaginated<AdminOrderRow>;
    perPage: number;
};

export type AdminOrderTransition = {
    status: string;
    label: string;
};

export type AdminOrderPrint = {
    id: number;
    zone: string;
    side: 'front' | 'back' | 'sleeve';
    placement: string | null;
    printSizeCode: string | null;
    designImageId: string;
    url: string;
    widthPx: number;
    heightPx: number;
};

export type AdminOrderItem = {
    id: number;
    name: string;
    size: string;
    color: string;
    unitPrice: number;
    quantity: number;
    prints: AdminOrderPrint[];
};

export type AdminOrderDetail = {
    id: number;
    publicToken: string;
    status: string;
    statusLabel: string;
    subtotal: number;
    shippingCost: number;
    total: number;
    firstName: string;
    lastName: string;
    email: string;
    phone: string;
    shippingMethod: 'domicilio' | 'sucursal';
    postalCode: string;
    province: string | null;
    provinceName: string | null;
    city: string | null;
    street: string | null;
    streetNumber: string | null;
    apartment: string | null;
    notes: string | null;
    branchId: string | null;
    branchName: string | null;
    mpPaymentId: string | null;
    needsReview: boolean;
    internalNote: string | null;
    createdAt: string | null;
    allowedTransitions: AdminOrderTransition[];
    items: AdminOrderItem[];
};

export type AdminOrdersShowProps = {
    order: AdminOrderDetail;
};
