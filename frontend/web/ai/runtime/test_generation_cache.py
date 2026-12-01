import unittest
from types import SimpleNamespace

from generation_cache import enable_nemotron_generation_cache


class NemotronGenerationCacheTests(unittest.TestCase):
    def test_bridges_initial_cache_created_by_remote_prepare_method(self):
        created_cache = object()

        class FakeNemotron:
            config = SimpleNamespace(model_type="nemotron_h")

            def prepare_inputs_for_generation(self, input_ids, **kwargs):
                return {"input_ids": input_ids, "past_key_values": created_cache}

        model = FakeNemotron()
        enable_nemotron_generation_cache(model)

        model_inputs = model.prepare_inputs_for_generation([1, 2])

        self.assertEqual(model_inputs["input_ids"], [1, 2])
        self.assertIs(model_inputs["cache_params"], created_cache)
        self.assertNotIn("past_key_values", model_inputs)

    def test_reuses_cache_params_from_previous_generation_step(self):
        existing_cache = object()

        class FakeNemotron:
            config = SimpleNamespace(model_type="nemotron_h")

            def prepare_inputs_for_generation(self, input_ids, **kwargs):
                self.past_key_values = kwargs.get("past_key_values")
                return {"input_ids": input_ids, "past_key_values": kwargs["past_key_values"]}

        model = FakeNemotron()
        enable_nemotron_generation_cache(model)

        model_inputs = model.prepare_inputs_for_generation([3], cache_params=existing_cache)

        self.assertIs(model.past_key_values, existing_cache)
        self.assertIs(model_inputs["cache_params"], existing_cache)

    def test_leaves_non_nemotron_generation_unchanged(self):
        original_prepare = lambda input_ids, **kwargs: {"input_ids": input_ids, **kwargs}

        model = SimpleNamespace(
            config=SimpleNamespace(model_type="llama"),
            prepare_inputs_for_generation=original_prepare,
        )
        enable_nemotron_generation_cache(model)

        self.assertIs(model.prepare_inputs_for_generation, original_prepare)


if __name__ == "__main__":
    unittest.main()
