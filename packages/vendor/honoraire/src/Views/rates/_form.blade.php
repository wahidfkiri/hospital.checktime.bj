<div class="row mb-3">
    <div class="col-md-6">
        <label for="speciality_id" class="form-label">Spécialité</label>
        <select class="form-control" id="speciality_id" name="speciality_id">
            <option value="">Toutes les spécialités</option>
            @foreach($specialities as $speciality)
                <option value="{{ $speciality->id }}">{{ $speciality->name }}</option>
            @endforeach
        </select>
        <div class="invalid-feedback" id="speciality_id-error"></div>
    </div>
    <div class="col-md-6">
        <label for="staff_profile_id" class="form-label">Profil</label>
        <select class="form-control" id="staff_profile_id" name="staff_profile_id">
            <option value="">Tous les profils</option>
            @foreach($profiles as $profile)
                <option value="{{ $profile->id }}">{{ $profile->name }}</option>
            @endforeach
        </select>
        <div class="invalid-feedback" id="staff_profile_id-error"></div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-6">
        <label for="occupation_type_id" class="form-label">Type d'occupation <span class="text-danger">*</span></label>
        <select class="form-control" id="occupation_type_id" name="occupation_type_id" required>
            <option value="">Sélectionner un type</option>
            @foreach($occupationTypes as $occupationType)
                <option value="{{ $occupationType->id }}">{{ $occupationType->name }}</option>
            @endforeach
        </select>
        <div class="invalid-feedback" id="occupation_type_id-error"></div>
    </div>
    <div class="col-md-6">
        <label for="hourly_rate" class="form-label">Taux horaire (F CFA) <span class="text-danger">*</span></label>
        <input type="number" class="form-control" id="hourly_rate" name="hourly_rate" required
               min="0" step="1" placeholder="2000">
        <div class="invalid-feedback" id="hourly_rate-error"></div>
    </div>
</div>

<div class="alert alert-info">
    <i class="bi bi-info-circle me-1"></i>
    Laisser <strong>Spécialité</strong> ou <strong>Profil</strong> à « Toutes / Tous » crée un taux
    général. À la vacation, le taux le plus spécifique l'emporte&nbsp;; si aucun ne correspond,
    le taux horaire du poste est utilisé.
</div>
