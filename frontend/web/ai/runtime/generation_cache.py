from __future__ import annotations

from typing import Any


def enable_nemotron_generation_cache(model: Any) -> None:
    """Bridge the Nemotron remote model's cache names to Transformers generation."""
    if getattr(model.config, "model_type", None) != "nemotron_h":
        return

    original_prepare = model.prepare_inputs_for_generation

    def prepare_inputs_for_generation(
        input_ids: Any, *args: Any, cache_params: Any = None, **kwargs: Any
    ) -> dict[str, Any]:
        if cache_params is not None:
            kwargs["past_key_values"] = cache_params

        model_inputs = original_prepare(input_ids, *args, **kwargs)
        if "past_key_values" in model_inputs:
            model_inputs["cache_params"] = model_inputs.pop("past_key_values")
        return model_inputs

    model.prepare_inputs_for_generation = prepare_inputs_for_generation
