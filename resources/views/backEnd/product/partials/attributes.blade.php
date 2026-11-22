@php
    $attributes = $data['attributes'] ?? [];
@endphp

@foreach($attributes as $key => $attribute)
    <div class="mb-3">
        <label class="form-label" for="attribute_{{$key}}">
            {{$attribute->name}}
        </label>
        <select name="attribute[{{$attribute->id}}][]"
                id="attribute_{{$key}}"
                class="selectpicker form-control attribute"
                data-attribute-id="{{$attribute->id}}"
                multiple>
            @foreach($attribute->get_items as $item)
                <option value="{{$item->id}}">{{$item->name}}</option>
            @endforeach
        </select>
    </div>
@endforeach

<script>
    $(function () {
        $('.selectpicker').selectpicker();
    });
</script>
