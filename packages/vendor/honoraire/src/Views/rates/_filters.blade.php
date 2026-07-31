<div class="col-md-3">
    <div class="form-group">
        <label for="filter_speciality_id">Spécialité</label>
        <select class="form-control" id="filter_speciality_id">
            <option value="">Toutes</option>
            @foreach($specialities as $speciality)
                <option value="{{ $speciality->id }}">{{ $speciality->name }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="col-md-2">
    <div class="form-group">
        <label for="filter_staff_profile_id">Profil</label>
        <select class="form-control" id="filter_staff_profile_id">
            <option value="">Tous</option>
            @foreach($profiles as $profile)
                <option value="{{ $profile->id }}">{{ $profile->name }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="col-md-2">
    <div class="form-group">
        <label for="filter_occupation_type_id">Type d'occupation</label>
        <select class="form-control" id="filter_occupation_type_id">
            <option value="">Tous</option>
            @foreach($occupationTypes as $occupationType)
                <option value="{{ $occupationType->id }}">{{ $occupationType->name }}</option>
            @endforeach
        </select>
    </div>
</div>
