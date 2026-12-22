export type Unit = "cm" | "in";
export type SizeGuideKey = "tops" | "bottoms" | "outerwear";

// A measurement range in centimeters: [from, to].
export type Range = [number, number];

export interface SizeGuide {
    title: string;
    intro: string;
    columns: { key: string; label: string }[]; // the measurement columns of the table
    rows: { size: string; values: Record<string, Range> }[];
    howToMeasure: { title: string; text: string }[];
}

export const sizeGuides: Record<SizeGuideKey, SizeGuide> = {
    tops: {
        title: "Tops size guide",
        intro: "T-shirts, polos, shirts and hoodies. These are body measurements, not garment measurements.",
        columns: [
            { key: "chest", label: "Chest" },
            { key: "waist", label: "Waist" },
            { key: "shoulder", label: "Shoulder" },
        ],
        rows: [
            {
                size: "S",
                values: {
                    chest: [91, 96],
                    waist: [76, 81],
                    shoulder: [43, 44],
                },
            },
            {
                size: "M",
                values: {
                    chest: [97, 102],
                    waist: [82, 87],
                    shoulder: [45, 46],
                },
            },
            {
                size: "L",
                values: {
                    chest: [103, 108],
                    waist: [88, 94],
                    shoulder: [47, 48],
                },
            },
            {
                size: "XL",
                values: {
                    chest: [109, 116],
                    waist: [95, 102],
                    shoulder: [49, 50],
                },
            },
            {
                size: "XXL",
                values: {
                    chest: [117, 124],
                    waist: [103, 110],
                    shoulder: [51, 52],
                },
            },
        ],
        howToMeasure: [
            {
                title: "Chest",
                text: "Wrap the tape around the fullest part of your chest, under your arms, keeping it level.",
            },
            {
                title: "Waist",
                text: "Measure around your natural waistline, just above the belly button.",
            },
            {
                title: "Shoulder",
                text: "Measure straight across your back from one shoulder edge to the other.",
            },
        ],
    },

    bottoms: {
        title: "Bottoms size guide",
        intro: "Jeans, chinos, pants and shorts. Sizes are your waist measurement in inches (30, 32, 34, 36).",
        columns: [
            { key: "waist", label: "Waist" },
            { key: "hip", label: "Hip" },
        ],
        rows: [
            { size: "30", values: { waist: [76, 79], hip: [93, 97] } },
            { size: "32", values: { waist: [81, 84], hip: [98, 102] } },
            { size: "34", values: { waist: [86, 89], hip: [103, 107] } },
            { size: "36", values: { waist: [91, 94], hip: [108, 112] } },
        ],
        howToMeasure: [
            {
                title: "Waist",
                text: "Measure around the place where you normally wear your pants, keeping the tape snug but not tight.",
            },
            {
                title: "Hip",
                text: "Measure around the fullest part of your hips and seat, with your feet together.",
            },
        ],
    },

    outerwear: {
        title: "Outerwear size guide",
        intro: "Jackets and coats. They are cut with room for a light layer underneath.",
        columns: [
            { key: "chest", label: "Chest" },
            { key: "shoulder", label: "Shoulder" },
            { key: "sleeve", label: "Sleeve" },
        ],
        rows: [
            {
                size: "S",
                values: {
                    chest: [94, 99],
                    shoulder: [44, 45],
                    sleeve: [63, 64],
                },
            },
            {
                size: "M",
                values: {
                    chest: [100, 105],
                    shoulder: [46, 47],
                    sleeve: [64, 65],
                },
            },
            {
                size: "L",
                values: {
                    chest: [106, 111],
                    shoulder: [48, 49],
                    sleeve: [65, 66],
                },
            },
            {
                size: "XL",
                values: {
                    chest: [112, 119],
                    shoulder: [50, 51],
                    sleeve: [66, 67],
                },
            },
            {
                size: "XXL",
                values: {
                    chest: [120, 127],
                    shoulder: [52, 53],
                    sleeve: [67, 68],
                },
            },
        ],
        howToMeasure: [
            {
                title: "Chest",
                text: "Measure around the fullest part of your chest over a thin layer, like a shirt.",
            },
            {
                title: "Shoulder",
                text: "Measure straight across your back from one shoulder edge to the other.",
            },
            {
                title: "Sleeve",
                text: "Measure from the edge of your shoulder to your wrist, with your arm slightly bent.",
            },
        ],
    },
};

// Advice that depends on the product's Fit attribute.
export const fitAdvice: Record<string, string> = {
    slim: "This item has a slim fit, cut close to the body. If you are between two sizes, we recommend the larger one.",
    regular: "This item has a regular fit and should be true to size.",
    relaxed:
        "This item has a relaxed fit with a roomier cut. If you prefer a closer fit, take one size down.",
    oversized:
        "This item has an oversized fit, designed to be loose. Take your normal size for the intended look, or one size down for less volume.",
};

// Formats a range in the chosen unit. Inches are converted from cm and rounded to one decimal.
export function formatRange([min, max]: Range, unit: Unit): string {
    const convert = (cm: number) =>
        unit === "cm" ? cm : Math.round((cm / 2.54) * 10) / 10;
    const from = convert(min);
    const to = convert(max);

    return from === to ? String(from) : `${from}–${to}`;
}
