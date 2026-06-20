# Manual Attribute Tagging

The current facial recognition pipeline (`BiometricService` and the Python `Face Service`) successfully detects faces, bounding boxes, and identities, but it fundamentally lacks a Deep Learning module capable of classifying full-body apparel (e.g., shirt color, glasses, mask). As a result, the Advanced Attribute Search cannot automatically filter suspects by clothing because the system has no way of extracting those attributes from the raw pixels.

To resolve this and make the Advanced Search fully functional without requiring a massive new AI Vision model, I propose implementing a **Manual Attribute Tagging** system (Human-in-the-Loop).

## Proposed Changes

### 1. Tagging UI on Detection Cards
- Add a "Tag Attributes" button to the detection cards on the dashboard and alerts pages.
- When clicked, this will open a modal allowing the operator to manually select the attributes (Top Color, Top Type, Bottom Color, Bottom Type, Gender, etc.) based on what they visually see in the captured image.

### 2. Backend Endpoint
- Create a new route and controller method (e.g., `RecognitionDetectionController@updateMetadata`) to handle the submission of these tags.
- The endpoint will merge the submitted tags into the existing `$detection->metadata` JSON column.

### 3. Display Updates
- Ensure that once a detection is tagged, the chips (e.g., 👚 White Shirt) correctly display on the card based on the manual tags.
- The Advanced Attribute Search will then flawlessly filter and return suspects based on these manually applied tags.

## User Review Required

> [!IMPORTANT]
> Since the current AI cannot automatically determine clothing colors, are you comfortable with implementing this Manual Tagging feature so operators can tag the attributes themselves before searching? Or would you prefer to integrate a third-party Vision API (like Gemini) to attempt to extract these automatically?
