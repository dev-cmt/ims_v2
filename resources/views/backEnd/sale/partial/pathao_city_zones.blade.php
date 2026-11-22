<div class="row">
    <div class="col mb-3">
        <label class="form-label" for="city_id">City</label>
        <select name="city_id" class="form-select city_id select2">
            <option value="">Select City</option>
            @foreach($cities as $p_city_id => $city_name)
                <option value="{{$p_city_id}}" {{$city_id == $p_city_id ?"selected":""}}>{{$city_name}}</option>
            @endforeach
        </select>
    </div>

    <div class="col mb-3">
        <label class="form-label" for="city_id">Zone</label>
        <select name="zone_id" class="form-select zone_id select2">
            <option value="">Select City</option>
            @foreach($zones as $p_zone_id => $zone_name)
                <option value="{{$p_zone_id}}" {{$zone_id == $p_zone_id ?"selected":""}}>{{$zone_name}}</option>
            @endforeach
        </select>
    </div>
</div>

<script>
    $('.select2').select2();
</script>
