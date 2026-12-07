export type AdminProductRow = {
    id: number;
    name: string;
    typeName: string;
    active: boolean;
    stockTotal: number;
};

export type AdminProductsIndexProps = {
    products: {
        data: AdminProductRow[];
    };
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
