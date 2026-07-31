<div class="row mb-3">
    <div class="col-md-6">
        <label for="staff_type" class="form-label">Type de personnel <span class="text-danger">*</span></label>
        <select class="form-control" id="staff_type" name="staff_type" required>
            @foreach($staffTypes as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
        <div class="invalid-feedback" id="staff_type-error"></div>
    </div>
    <div class="col-md-6">
        <label for="speciality_id" class="form-label">Spécialité</label>
        <select class="form-control" id="speciality_id" name="speciality_id">
            <option value="">Sélectionner une spécialité</option>
            @foreach($specialities as $speciality)
                <option value="{{ $speciality->id }}">{{ $speciality->name }}</option>
            @endforeach
        </select>
        <div class="form-text">Réservée au personnel soignant.</div>
        <div class="invalid-feedback" id="speciality_id-error"></div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-6">
        <label for="staff_profile_id" class="form-label">Profil</label>
        <select class="form-control" id="staff_profile_id" name="staff_profile_id">
            <option value="">Sélectionner un profil</option>
            @foreach($profiles as $profile)
                <option value="{{ $profile->id }}">{{ $profile->name }}</option>
            @endforeach
        </select>
        <div class="invalid-feedback" id="staff_profile_id-error"></div>
    </div>
    <div class="col-md-6">
        <label for="hourly_rate" class="form-label">Taux horaire (F CFA) <span class="text-danger">*</span></label>
        <input type="number" class="form-control" id="hourly_rate" name="hourly_rate" required
               min="0" step="1" placeholder="1700">
        <div class="form-text">Montant perçu pour 1 heure.</div>
        <div class="invalid-feedback" id="hourly_rate-error"></div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-12">
        <label for="name" class="form-label">Nom du poste <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="name" name="name" required maxlength="255"
               placeholder="Aide-soignant, Docteur en Cardiologie, Professeur en Gynécologie...">
        <div class="invalid-feedback" id="name-error"></div>
    </div>
</div>

<div class="alert alert-info">
    <i class="bi bi-info-circle me-1"></i>
    Ce taux sert de valeur de repli. Si un taux correspondant au contexte de la vacation
    (spécialité × profil × type d'occupation) existe dans <strong>Gestion des taux</strong>,
    c'est celui-là qui s'applique.
</div>
