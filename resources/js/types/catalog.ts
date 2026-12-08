export type CatalogProductSummary = {
    id: number;
    name: string;
    description: string | null;
};

export type CatalogType = {
    code: string;
    name: string;
    fromPrice: number;
    products: CatalogProductSummary[];
};

export type CatalogIndexProps = {
    types: CatalogType[];
    query: string;
};

export type CatalogProductDetail = {
    id: number;
    name: string;
    description: string | null;
    typeCode: string;
    customizable: boolean;
    allowsMultiplePrints: boolean;
    widthCm: number;
};

export type CatalogVariant = {
    id: number;
    size: string;
    color: string;
    stock: number;
};

export type CatalogShowProps = {
    product: CatalogProductDetail;
    variants: CatalogVariant[];
};
