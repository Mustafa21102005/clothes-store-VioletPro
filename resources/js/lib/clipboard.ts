// Copies text and tells you whether it worked.
export async function copyText(text: string): Promise<boolean> {
    // The modern way. It only exists on secure addresses (HTTPS or localhost).
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);
            return true;
        }
    } catch {
        // fall through to the old method below
    }

    // The old way: put the text in a hidden box, select it, and ask the browser to copy the selection.
    const box = document.createElement("textarea");
    box.value = text;
    box.style.position = "fixed"; // so adding it doesn't scroll the page
    box.style.opacity = "0";
    document.body.appendChild(box);
    box.select();
    const copied = document.execCommand("copy");
    document.body.removeChild(box);

    return copied;
}
