export type PrintSide = 'front' | 'back' | 'sleeve';

export type PrintZoneCode =
    | 'front_center'
    | 'front_left_chest'
    | 'front_right_chest'
    | 'back_center'
    | 'sleeve_left'
    | 'sleeve_right';

export type PrintZoneOption = {
    code: PrintZoneCode;
    side: PrintSide;
};

export type PrintSizeOption = {
    code: string;
    surcharge: number;
    widthCm: number;
    heightCm: number;
    minPx: [number, number];
    allowed: {
        front: boolean;
        back: boolean;
        sleeve: boolean;
    };
};

export type ProvinceOption = {
    code: string;
    name: string;
};

export type AuthUser = {
    id: number;
    is_admin: boolean;
};

export type SharedProps = {
    auth: {
        user: AuthUser | null;
    };
    printZones: PrintZoneOption[];
    printSizes: PrintSizeOption[];
    shippingFreeFrom: number;
    provinces: ProvinceOption[];
    flash: {
        success: string | null;
        desactivado: string | null;
    };
};
