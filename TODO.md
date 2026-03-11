
# Smart Triage Modification - TODO

## Task: 
- Remove Patient Assessment form for physician (only for nurse UI)
- When physician clicks "Diagnose" in patient queue, show diagnose form
- When diagnose is submitted, save to medical record

## Changes Needed:

### 1. smart_triage.php
- [x] Remove Patient Assessment form for physicians
- [x] Keep only queue display for physicians
- [x] Add diagnosis modal for physicians
- [x] Update form handling - physicians submit diagnosis only
- [x] Save diagnosis to medical_records table

### 2. db_functions.php
- [x] Add deleteTriageRecord() function

## Status: COMPLETED



