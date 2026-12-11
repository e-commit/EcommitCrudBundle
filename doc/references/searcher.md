# Search form options

## Available options

| Option | Description | Required  | Default value |
| ------ | ----------- | --------| ----------------- |
| autovalidate | If `true`, enables automatic validation (depending on the filters used) | No | true |
| validation_groups | Validation group | No | null |
| form_options | Options of the generated Symfony form | No | [ ] |


## Defining the options

In the controller, pass the options in the 3rd argument (array) of the `createSearchForm` method.
