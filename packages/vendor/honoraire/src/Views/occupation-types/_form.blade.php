<div class="row mb-3">
    <div class="col-md-8">
        <label for="name" class="form-label">Libellé <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="name" name="name" required maxlength="255"
               placeholder="Jour, Nuit, Week-end, Jour férié...">
        <div class="invalid-feedback" id="name-error"></div>
    </div>
    <div class="col-md-4">
        <label for="code" class="form-label">Code <span class="text-danger">*</span></label>
        <input type="text" class="form-control text-uppercase" id="code" name="code" required maxlength="50"
               placeholder="JOUR">
        <div class="invalid-feedback" id="code-error"></div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-6">
        <label for="start_time" class="form-label">Début du créneau</label>
        <input type="time" class="form-control" id="start_time" name="start_time">
        <div class="invalid-feedback" id="start_time-error"></div>
    </div>
    <div class="col-md-6">
        <label for="end_time" class="form-label">Fin du créneau</label>
        <input type="time" class="form-control" id="end_time" name="end_time">
        <div class="invalid-feedback" id="end_time-error"></div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-12">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="applies_to_weekend" name="applies_to_weekend" value="1">
            <label class="form-check-label" for="applies_to_weekend">S'applique aux week-ends</label>
        </div>
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="applies_to_holiday" name="applies_to_holiday" value="1">
            <label class="form-check-label" for="applies_to_holiday">S'applique aux jours fériés</label>
        </div>
    </div>
</div>

<div class="alert alert-info">
    <i class="bi bi-info-circle me-1"></i>
    Ordre de détermination du type applicable à une vacation&nbsp;: jour férié, puis week-end,
    puis créneau horaire. Laissez le créneau vide pour un type qui ne dépend pas de l'heure.
</div>
