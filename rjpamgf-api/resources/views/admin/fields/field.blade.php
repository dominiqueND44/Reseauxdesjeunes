{{--
    Champ de formulaire générique.
    Variables : $field (définition), $path (chemin du parent, '' à la racine), $value (valeur actuelle), $editFr (bool)
    Facultatif : $heroPreview (bool) affiche l'aperçu du titre de la grande bannière sous le champ data.title.
    Les noms envoyés (name="...") ne changent pas : Fields.php et les tests s'appuient dessus.
--}}
@use('App\Support\Fields')
@use('App\Support\Icons')
@php
    $type = $field['type'];
    $dot = Fields::join($path, $field['name']);
    $name = Fields::htmlName($dot);
    $id = 'f-' . str_replace('.', '-', $dot);
    $hasOld = session()->hasOldInput();
    $req = !empty($field['required']);
    $readonly = !empty($field['readonly']);
    $help = $field['help'] ?? null;
    $label = $field['label'];
    $isTone = ($field['options'] ?? null) === 'rjpamgf.tones';
    $wide = !empty($field['wide']) || in_array($type, ['trans', 'trans_area', 'textarea', 'image', 'file', 'video', 'icon', 'belongs_to_many', 'repeater', 'group'], true);
    $hasError = $errors->has($dot);
    $describedBy = trim(($help ? "$id-help " : '') . ($hasError ? "$id-error" : ''));
@endphp

@switch($type)
    @case('trans')
    @case('trans_area')
        @php
            $vals = [];
            foreach (['fr', 'en'] as $l) {
                $vals[$l] = (string) old("$dot.$l", is_array($value) ? ($value[$l] ?? '') : ($l === 'fr' ? $value : ''));
            }
        @endphp
        <div class="field field--wide" role="group" aria-labelledby="{{ $id }}-label">
            <span class="field__label" id="{{ $id }}-label">{{ $label }}@if($req)<span class="req" aria-hidden="true">*</span><span class="sr-only"> (obligatoire)</span>@endif</span>
            <div class="trans" data-trans>
                @foreach (['fr' => 'FR', 'en' => 'EN'] as $lang => $code)
                    @php
                        $v = $vals[$lang];
                        $ro = $lang === 'fr' && !$editFr;
                        $err = $errors->first("$dot.$lang");
                        $fid = "$id-$lang";
                        $missing = $lang === 'en' && trim($v) === '' && trim($vals['fr']) !== '';
                        $desc = trim(($help ? "$id-help " : '') . ($err ? "$fid-error" : ''));
                    @endphp
                    <div @class(['trans__col', 'is-missing' => $missing]) @if($lang === 'en') data-trans-en @else data-trans-fr @endif>
                        <div class="trans__head">
                            <label class="lang-tag lang-tag--{{ $lang }}" for="{{ $fid }}"><span class="sr-only">{{ $label }}, version {{ $lang === 'fr' ? 'française' : 'anglaise' }}</span><span aria-hidden="true">{{ $code }}</span></label>
                            @if ($ro)<span class="ro-note">{{ Icons::svg('eye', 14) }} Lecture seule</span>@endif
                            @if ($lang === 'en')<span class="todo">Traduction à faire</span>@endif
                        </div>
                        @if ($type === 'trans')
                            <input type="text" id="{{ $fid }}" name="{{ $name }}[{{ $lang }}]" value="{{ $v }}" lang="{{ $lang }}" @readonly($ro) @class(['is-invalid' => $err]) @if($req && $lang === 'fr') aria-required="true" @endif @if($err) aria-invalid="true" @endif @if($desc) aria-describedby="{{ $desc }}" @endif>
                        @else
                            <textarea id="{{ $fid }}" name="{{ $name }}[{{ $lang }}]" rows="{{ $field['rows'] ?? 4 }}" lang="{{ $lang }}" data-count @readonly($ro) @class(['is-invalid' => $err]) @if($req && $lang === 'fr') aria-required="true" @endif @if($err) aria-invalid="true" @endif @if($desc) aria-describedby="{{ $desc }}" @endif>{{ $v }}</textarea>
                            <small class="counter" data-counter>{{ mb_strlen($v) }} caractère{{ mb_strlen($v) > 1 ? 's' : '' }}</small>
                        @endif
                        @if ($err)<p class="error" id="{{ $fid }}-error">{{ Icons::svg('alert', 16) }}<span>{{ $err }}</span></p>@endif
                    </div>
                @endforeach
            </div>
            @if($help)<small class="help" id="{{ $id }}-help">{{ $help }}</small>@endif
            @if (!empty($heroPreview) && $dot === 'data.title')
                <div class="hero-preview" data-hero-preview data-base="data" aria-live="polite">
                    <span class="hero-preview__label">Aperçu du titre sur le site</span>
                    @foreach (['fr' => 'FR', 'en' => 'EN'] as $lang => $code)
                        <div class="hero-preview__row"><span class="lang-tag lang-tag--{{ $lang }}" aria-hidden="true">{{ $code }}</span><span class="hero-preview__title" data-preview-lang="{{ $lang }}"></span></div>
                    @endforeach
                </div>
            @endif
        </div>
        @break

    @case('textarea')
        @php $v = (string) old($dot, $value); @endphp
        <div class="field field--wide">
            <label class="field__label" for="{{ $id }}">{{ $label }}@if($req)<span class="req" aria-hidden="true">*</span>@endif</label>
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $field['rows'] ?? 4 }}" data-count @readonly($readonly) @class(['is-invalid' => $hasError]) @if($req) aria-required="true" @endif @if($hasError) aria-invalid="true" @endif @if($describedBy) aria-describedby="{{ $describedBy }}" @endif>{{ $v }}</textarea>
            <small class="counter" data-counter>{{ mb_strlen($v) }} caractère{{ mb_strlen($v) > 1 ? 's' : '' }}</small>
            @error($dot)<p class="error" id="{{ $id }}-error">{{ Icons::svg('alert', 16) }}<span>{{ $message }}</span></p>@enderror
            @if($help)<small class="help" id="{{ $id }}-help">{{ $help }}</small>@endif
        </div>
        @break

    @case('icon')
        @php $options = Fields::options($field); $current = (string) old($dot, $value); @endphp
        <fieldset class="field field--wide" @if($describedBy) aria-describedby="{{ $describedBy }}" @endif>
            <legend class="field__label">{{ $label }}@if($req)<span class="req" aria-hidden="true">*</span><span class="sr-only"> (obligatoire)</span>@endif</legend>
            <div class="choices">
                @unless ($req)
                    <label class="choice"><input class="choice__input" type="radio" name="{{ $name }}" value="" @checked($current === '')><span class="choice__box choice__box--none">{{ Icons::svg('close', 26) }}<span>Aucune</span></span></label>
                @endunless
                @foreach ($options as $k => $optLabel)
                    <label class="choice"><input class="choice__input" type="radio" name="{{ $name }}" value="{{ $k }}" @checked($current === (string) $k)><span class="choice__box">{{ Icons::svg((string) $k, 26) }}<span>{{ $optLabel }}</span></span></label>
                @endforeach
            </div>
            @error($dot)<p class="error" id="{{ $id }}-error">{{ Icons::svg('alert', 16) }}<span>{{ $message }}</span></p>@enderror
            @if($help)<small class="help" id="{{ $id }}-help">{{ $help }}</small>@endif
        </fieldset>
        @break

    @case('select')
    @case('belongs_to')
        @php $options = Fields::options($field); $current = (string) old($dot, $value); @endphp
        @if ($isTone)
            <fieldset class="field" @if($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                <legend class="field__label">{{ $label }}@if($req)<span class="req" aria-hidden="true">*</span><span class="sr-only"> (obligatoire)</span>@endif</legend>
                <div class="swatches">
                    @foreach ($options as $k => $optLabel)
                        <label class="choice"><input class="choice__input" type="radio" name="{{ $name }}" value="{{ $k }}" @checked($current === (string) $k)><span class="choice__box"><span class="swatch swatch--{{ $k }}"></span>{{ $optLabel }}</span></label>
                    @endforeach
                </div>
                @error($dot)<p class="error" id="{{ $id }}-error">{{ Icons::svg('alert', 16) }}<span>{{ $message }}</span></p>@enderror
                @if($help)<small class="help" id="{{ $id }}-help">{{ $help }}</small>@endif
            </fieldset>
        @else
            <div @class(['field', 'field--wide' => $wide])>
                <label class="field__label" for="{{ $id }}">{{ $label }}@if($req)<span class="req" aria-hidden="true">*</span>@endif</label>
                <select id="{{ $id }}" name="{{ $name }}" @class(['is-invalid' => $hasError]) @if($req) aria-required="true" @endif @if($hasError) aria-invalid="true" @endif @if($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                    @unless($req)<option value="">Aucun</option>@endunless
                    @foreach ($options as $k => $optLabel)
                        <option value="{{ $k }}" @selected($current === (string) $k)>{{ $optLabel }}</option>
                    @endforeach
                </select>
                @error($dot)<p class="error" id="{{ $id }}-error">{{ Icons::svg('alert', 16) }}<span>{{ $message }}</span></p>@enderror
                @if($help)<small class="help" id="{{ $id }}-help">{{ $help }}</small>@endif
            </div>
        @endif
        @break

    @case('belongs_to_many')
        @php $options = Fields::options($field); $selected = array_map('intval', (array) old($dot, $value ?? [])); @endphp
        <fieldset class="field field--wide">
            <legend class="field__label">{{ $label }}</legend>
            <div class="checks">
                @foreach ($options as $k => $optLabel)
                    <label class="check"><input type="checkbox" name="{{ $name }}[]" value="{{ $k }}" @checked(in_array((int) $k, $selected, true))> {{ $optLabel }}</label>
                @endforeach
            </div>
            @if($help)<small class="help">{{ $help }}</small>@endif
        </fieldset>
        @break

    @case('checkbox')
        @php $checked = $hasOld ? (bool) old($dot) : (bool) $value; @endphp
        <div class="field field--switch">
            <input type="hidden" name="{{ $name }}" value="0">
            <label class="switch" for="{{ $id }}"><input type="checkbox" role="switch" id="{{ $id }}" name="{{ $name }}" value="1" @checked($checked)><span>{{ $label }}</span></label>
            @if($help)<small class="help">{{ $help }}</small>@endif
        </div>
        @break

    @case('image')
        @php $stored = is_string($value) ? $value : ''; $url = \App\Support\Media::url($stored ?: null); @endphp
        <div class="field field--wide" role="group" aria-labelledby="{{ $id }}-label">
            <span class="field__label" id="{{ $id }}-label">{{ $label }}@if($req)<span class="req" aria-hidden="true">*</span>@endif</span>
            <div @class(['imgfield', 'imgfield--empty' => !$url]) data-image-field>
                <input type="hidden" name="{{ $name }}" value="{{ $stored }}">
                @if ($url)
                    <figure class="imgfield__current" data-current>
                        <img src="{{ $url }}" alt="">
                        <figcaption data-current-caption>Image actuelle</figcaption>
                    </figure>
                @endif
                <div class="imgfield__side">
                    <div class="dropzone" data-dropzone>
                        <input type="file" id="{{ $id }}" name="{{ Fields::htmlName($dot . '__upload') }}" accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml" aria-label="{{ $label }} : choisir un fichier" aria-describedby="{{ $id }}-formats{{ $hasError ? " $id-error" : '' }}">
                        <span class="dropzone__icon" aria-hidden="true">{{ Icons::svg('upload', 24) }}</span>
                        <span class="dropzone__text">
                            <strong>{{ $url ? "Remplacer l'image" : 'Ajouter une image' }}</strong>
                            <span>Glissez-déposez un fichier ici ou cliquez pour le choisir.</span>
                            <span class="dropzone__file" data-drop-file hidden></span>
                        </span>
                        <img class="dropzone__preview" data-drop-preview alt="" hidden>
                    </div>
                    <small class="help" id="{{ $id }}-formats">JPG, PNG, WEBP, GIF ou SVG, 5 Mo maximum. La localisation GPS des photos JPG est retirée automatiquement.</small>
                    @if (!empty($field['consent']))
                        <label class="consent" data-consent>
                            <input type="checkbox" name="{{ Fields::htmlName($dot . '__consent') }}" value="1">
                            <span><strong>Accord obligatoire pour une nouvelle photo :</strong> les personnes reconnaissables sur la photo ont donné leur accord pour sa publication.</span>
                        </label>
                    @endif
                    @if ($url)
                        <label class="remove-toggle">
                            <input type="checkbox" name="{{ Fields::htmlName($dot . '__remove') }}" value="1" data-remove>
                            {{ Icons::svg('trash', 16) }}<span>Retirer l'image</span>
                        </label>
                    @endif
                </div>
            </div>
            @error($dot)<p class="error" id="{{ $id }}-error">{{ Icons::svg('alert', 16) }}<span>{{ $message }}</span></p>@enderror
            @if($help)<small class="help" id="{{ $id }}-help">{{ $help }}</small>@endif
        </div>
        @break

    @case('file')
        @php $stored = is_string($value) ? $value : ''; $url = \App\Support\Media::url($stored ?: null); @endphp
        <div class="field field--wide" role="group" aria-labelledby="{{ $id }}-label">
            <span class="field__label" id="{{ $id }}-label">{{ $label }}@if($req)<span class="req" aria-hidden="true">*</span>@endif</span>
            <div class="imgfield imgfield--empty" data-image-field>
                <input type="hidden" name="{{ $name }}" value="{{ $stored }}">
                <div class="imgfield__side">
                    @if ($url)
                        <p class="file-current" data-current>
                            {{ Icons::svg('book', 18) }}
                            <a href="{{ $url }}" target="_blank" rel="noopener">{{ basename($stored) }}</a>
                            <span class="muted" data-current-caption data-kept="Document actuel" data-removed="Sera retiré à l'enregistrement">Document actuel</span>
                        </p>
                    @endif
                    <div class="dropzone" data-dropzone data-max-mb="{{ $field['max_mb'] ?? 10 }}">
                        <input type="file" id="{{ $id }}" name="{{ Fields::htmlName($dot . '__upload') }}" accept="application/pdf,.pdf" aria-label="{{ $label }} : choisir un fichier PDF" aria-describedby="{{ $id }}-formats{{ $hasError ? " $id-error" : '' }}">
                        <span class="dropzone__icon" aria-hidden="true">{{ Icons::svg('upload', 24) }}</span>
                        <span class="dropzone__text">
                            <strong>{{ $url ? 'Remplacer le document' : 'Ajouter un document' }}</strong>
                            <span>Glissez-déposez un PDF ici ou cliquez pour le choisir.</span>
                            <span class="dropzone__file" data-drop-file hidden></span>
                        </span>
                        <img class="dropzone__preview" data-drop-preview alt="" hidden>
                    </div>
                    <small class="help" id="{{ $id }}-formats">PDF uniquement, {{ $field['max_mb'] ?? 10 }} Mo maximum.</small>
                    @if ($url)
                        <label class="remove-toggle">
                            <input type="checkbox" name="{{ Fields::htmlName($dot . '__remove') }}" value="1" data-remove>
                            {{ Icons::svg('trash', 16) }}<span data-keep="Garder le document">Retirer le document</span>
                        </label>
                    @endif
                </div>
            </div>
            @error($dot)<p class="error" id="{{ $id }}-error">{{ Icons::svg('alert', 16) }}<span>{{ $message }}</span></p>@enderror
            @if($help)<small class="help" id="{{ $id }}-help">{{ $help }}</small>@endif
        </div>
        @break

    @case('video')
        @php $stored = is_string($value) ? $value : ''; $url = \App\Support\Media::url($stored ?: null); $maxMb = $field['max_mb'] ?? 200; @endphp
        <div class="field field--wide" role="group" aria-labelledby="{{ $id }}-label">
            <span class="field__label" id="{{ $id }}-label">{{ $label }}@if($req)<span class="req" aria-hidden="true">*</span>@endif</span>
            <div class="imgfield imgfield--empty" data-image-field>
                <input type="hidden" name="{{ $name }}" value="{{ $stored }}">
                <div class="imgfield__side">
                    @if ($url)
                        <div class="file-current file-current--video" data-current>
                            <video src="{{ $url }}#t=0.1" controls preload="metadata" class="video-preview"></video>
                            <span class="muted" data-current-caption data-kept="Vidéo actuelle" data-removed="Sera retirée à l'enregistrement">Vidéo actuelle</span>
                        </div>
                    @endif
                    <div class="dropzone" data-dropzone data-max-mb="{{ $maxMb }}">
                        <input type="file" id="{{ $id }}" name="{{ Fields::htmlName($dot . '__upload') }}" accept="video/mp4,video/webm,video/quicktime,.mp4,.m4v,.webm,.mov" aria-label="{{ $label }} : choisir un fichier vidéo" aria-describedby="{{ $id }}-formats{{ $hasError ? " $id-error" : '' }}{{ $help ? " $id-help" : '' }}">
                        <span class="dropzone__icon" aria-hidden="true">{{ Icons::svg('upload', 24) }}</span>
                        <span class="dropzone__text">
                            <strong>{{ $url ? 'Remplacer la vidéo' : 'Ajouter une vidéo' }}</strong>
                            <span>Glissez-déposez une vidéo ici ou cliquez pour la choisir.</span>
                            <span class="dropzone__file" data-drop-file hidden></span>
                        </span>
                        <img class="dropzone__preview" data-drop-preview alt="" hidden>
                    </div>
                    <small class="help" id="{{ $id }}-formats">MP4 (recommandé), WebM ou MOV, {{ $maxMb }} Mo maximum. L'envoi peut prendre quelques minutes : gardez la page ouverte.</small>
                    @if ($url)
                        <label class="remove-toggle">
                            <input type="checkbox" name="{{ Fields::htmlName($dot . '__remove') }}" value="1" data-remove>
                            {{ Icons::svg('trash', 16) }}<span data-keep="Garder la vidéo">Retirer la vidéo</span>
                        </label>
                    @endif
                </div>
            </div>
            @error($dot)<p class="error" id="{{ $id }}-error">{{ Icons::svg('alert', 16) }}<span>{{ $message }}</span></p>@enderror
            @if($help)<small class="help" id="{{ $id }}-help">{{ $help }}</small>@endif
        </div>
        @break

    @case('group')
        @php
            $optional = !empty($field['optional']);
            $enabled = !$optional || ($hasOld ? (bool) old("$dot._enabled") : $value !== null);
        @endphp
        <fieldset @class(['group', 'is-off' => !$enabled]) @if($optional) data-optional-group @endif>
            <legend class="group__title">{{ $label }}</legend>
            @if ($optional)
                <div class="group__switch">
                    <input type="hidden" name="{{ $name }}[_enabled]" value="0">
                    <label class="switch" for="{{ $id }}-enabled"><input type="checkbox" role="switch" id="{{ $id }}-enabled" name="{{ $name }}[_enabled]" value="1" @checked($enabled) data-optional-toggle aria-controls="{{ $id }}-body"><span>Afficher</span></label>
                </div>
            @endif
            <div class="group__body form-grid" id="{{ $id }}-body" @if(!$enabled) hidden @endif>
                @foreach ($field['fields'] as $sub)
                    @include('admin.fields.field', ['field' => $sub, 'path' => $dot, 'value' => is_array($value) ? ($value[$sub['name']] ?? null) : null])
                @endforeach
            </div>
        </fieldset>
        @break

    @case('repeater')
        @php
            $rows = array_values((array) ($hasOld ? old($dot, []) : ($value ?? [])));
            $min = (int) ($field['min'] ?? 0);
            $max = (int) ($field['max'] ?? 50);
        @endphp
        <fieldset class="group repeater" data-repeater data-min="{{ $min }}" data-max="{{ $max }}">
            <legend class="group__title">{{ $label }}</legend>
            <div class="group__body">
                @if($help)<small class="help">{{ $help }}</small>@endif
                @error($dot)<p class="error">{{ Icons::svg('alert', 16) }}<span>{{ $message }}</span></p>@enderror
                <div class="repeater__rows" data-rows data-base="{{ $dot }}">
                    @foreach ($rows as $i => $row)
                        @include('admin.fields.repeater-row', ['index' => $i, 'rowPath' => "$dot.$i", 'row' => is_array($row) ? $row : []])
                    @endforeach
                </div>
                <p class="repeater__empty" data-rows-empty @if(count($rows)) hidden @endif>Aucun élément pour le moment.</p>
                <template data-template>
                    @include('admin.fields.repeater-row', ['index' => null, 'rowPath' => "$dot.__INDEX__", 'row' => []])
                </template>
                <div class="repeater__foot">
                    <button type="button" class="btn btn--yellow btn--sm" data-row-add>{{ Icons::svg('plus', 18) }} Ajouter un élément</button>
                    <span class="repeater__count" data-row-count aria-live="polite">{{ count($rows) }} / {{ $max }}@if($min) (minimum {{ $min }})@endif</span>
                </div>
            </div>
        </fieldset>
        @break

    @default
        @php
            $inputType = ['email' => 'email', 'url' => 'url', 'number' => 'number', 'date' => 'date'][$type] ?? 'text';
            $v = old($dot, $value);
            $pathHelp = $type === 'path' ? "Adresse d'une page du site, sans /en. Vide = accueil." : null;
            if ($pathHelp && !$help) { $describedBy = trim("$id-help " . ($hasError ? "$id-error" : '')); }
        @endphp
        <div @class(['field', 'field--wide' => $wide])>
            <label class="field__label" for="{{ $id }}">{{ $label }}@if($req)<span class="req" aria-hidden="true">*</span>@endif</label>
            @if ($type === 'path')
                <div class="input-prefix">
                    <span class="input-prefix__text" aria-hidden="true">/</span>
                    <input type="text" id="{{ $id }}" name="{{ $name }}" value="{{ $v }}" placeholder="ex. nos-actions/domaines" spellcheck="false" @readonly($readonly) @class(['is-invalid' => $hasError]) @if($hasError) aria-invalid="true" @endif @if($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                </div>
            @else
                <input type="{{ $inputType }}" id="{{ $id }}" name="{{ $name }}" value="{{ $v }}" @readonly($readonly) @class(['is-invalid' => $hasError]) @if($req && !$readonly) aria-required="true" @endif @if($hasError) aria-invalid="true" @endif @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($type === 'number') step="1" inputmode="numeric" @endif @if($type === 'slug') spellcheck="false" @endif @if($type === 'email') autocomplete="off" @endif>
            @endif
            @error($dot)<p class="error" id="{{ $id }}-error">{{ Icons::svg('alert', 16) }}<span>{{ $message }}</span></p>@enderror
            @if ($help || $pathHelp)<small class="help" id="{{ $id }}-help">{{ $help }}{{ $help && $pathHelp ? ' ' : '' }}{{ $pathHelp }}</small>@endif
        </div>
@endswitch
