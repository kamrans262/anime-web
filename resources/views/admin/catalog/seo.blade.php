<details><summary>Advanced SEO (optional)</summary>
<div class="field"><label for="seo_title">SEO title</label><input id="seo_title" name="seo_title" maxlength="160" value="{{ old('seo_title',$record?->seo_title) }}" placeholder="Generated from title automatically"></div>
<div class="field"><label for="seo_description">SEO description</label><textarea id="seo_description" name="seo_description" maxlength="320" placeholder="Generated from description automatically">{{ old('seo_description',$record?->seo_description) }}</textarea></div>
</details>
