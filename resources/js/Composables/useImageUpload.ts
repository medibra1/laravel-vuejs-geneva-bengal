import { ref } from 'vue';

export interface UploadedImage {
    /** Media id — what image/gallery blocks store. */
    id: number;
    /** Original file URL — what the rich-text editor inserts into HTML. */
    url: string;
}

function readXsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

/**
 * Uploads one image to the page editor's media endpoint
 * (Admin\EditorUploadController). Plain fetch, not an Inertia visit: the
 * page form must stay where it is, with its unsaved edits.
 */
export function useImageUpload() {
    const uploading = ref(false);
    const error = ref('');

    async function upload(file: File): Promise<UploadedImage | null> {
        uploading.value = true;
        error.value = '';

        try {
            const body = new FormData();
            body.append('image', file);

            const response = await fetch(route('admin.media.upload'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': readXsrfToken(),
                },
                body,
            });

            if (!response.ok) {
                throw new Error(`Upload failed with status ${response.status}`);
            }

            return (await response.json()) as UploadedImage;
        } catch {
            error.value = "L'image n'a pas pu être envoyée.";

            return null;
        } finally {
            uploading.value = false;
        }
    }

    return { upload, uploading, error };
}
