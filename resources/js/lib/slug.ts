// Turns "Slim Fit Jeans!" into "slim-fit-jeans", for a product's web address.
export function slugify(text: string): string {
    return text
        .toLowerCase()
        .normalize("NFKD") // splits "é" into "e" plus an accent mark
        .replace(/[\u0300-\u036f]/g, "") // removes the accent marks
        .replace(/[^a-z0-9]+/g, "-") // anything that isn't a letter or digit becomes a dash
        .replace(/^-+|-+$/g, ""); // no dashes at the start or end
}
