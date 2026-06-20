<?php
$detections = \App\Models\RecognitionDetection::all();
foreach($detections as $d) {
    $meta = $d->metadata ?? [];
    if (isset($meta["top_color"])) {
        unset($meta["top_color"]);
        unset($meta["top_type"]);
        unset($meta["bottom_color"]);
        unset($meta["bottom_type"]);
        unset($meta["gender"]);
        unset($meta["age"]);
        unset($meta["glasses"]);
        unset($meta["mask"]);
        unset($meta["headwear"]);
        $d->metadata = empty($meta) ? null : $meta;
        $d->save();
    }
}
echo "Cleared mock attributes.\n";

